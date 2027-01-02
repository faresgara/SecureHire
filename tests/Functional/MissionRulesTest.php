<?php

namespace App\Tests\Functional;

use App\Entity\Engagement;
use App\Entity\Researcher;
use App\Entity\Scope;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\EngagementStatus;
use App\Enum\ResearcherStatus;
use App\Enum\ScopeType;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\Workflow\Transition;

/** The mission workflow and the format of the targets */
final class MissionRulesTest extends KernelTestCase
{
    /** @param list<string> $expected */
    #[DataProvider('provideTransitions')]
    public function testOnlyTheListedChangesArePossible(EngagementStatus $status, array $expected): void
    {
        self::assertSame($expected, $this->enabledTransitions($this->mission($status)));
    }

    /** @return iterable<string, array{EngagementStatus, list<string>}> */
    public static function provideTransitions(): iterable
    {
        yield 'pending' => [EngagementStatus::Pending, ['accept', 'decline', 'cancel']];
        yield 'accepted' => [EngagementStatus::Accepted, ['start', 'cancel']];
        yield 'in progress' => [EngagementStatus::InProgress, ['deliver']];
        yield 'delivered' => [EngagementStatus::Delivered, ['close']];
        yield 'closed' => [EngagementStatus::Closed, []];
        yield 'cancelled' => [EngagementStatus::Cancelled, []];
    }

    public function testAMissionNeedsAnApprovedResearcher(): void
    {
        $mission = $this->mission(EngagementStatus::Pending);
        $mission->getResearcher()?->setStatus(ResearcherStatus::Suspended);
        self::assertSame(['decline', 'cancel'], $this->enabledTransitions($mission));

        self::assertSame(['cancel'], $this->enabledTransitions($mission->setResearcher(null)));
    }

    public function testTheWorkNeedsAnAuthorisation(): void
    {
        $mission = $this->mission(EngagementStatus::Accepted)->setAuthorizationAccepted(false);

        self::assertSame(['cancel'], $this->enabledTransitions($mission));
    }

    #[DataProvider('provideTargets')]
    public function testTargetFormat(ScopeType $type, string $value, bool $valid): void
    {
        $target = (new Scope())->setType($type)->setValue($value);

        self::assertCount($valid ? 0 : 1, self::getContainer()->get(ValidatorInterface::class)->validate($target));
    }

    /** @return iterable<string, array{ScopeType, string, bool}> */
    public static function provideTargets(): iterable
    {
        $targets = [
            [ScopeType::Url, 'https://shop.example.com/login', true],
            [ScopeType::Url, 'http://intranet:8080', true],
            [ScopeType::Url, 'shop.example.com', false],
            [ScopeType::Url, 'javascript:alert(1)', false],
            [ScopeType::Url, 'file:///etc/passwd', false],
            [ScopeType::Url, 'https://admin:secret@shop.example.com', false],
            [ScopeType::Url, 'http://localhost/admin', false],
            [ScopeType::Url, 'http://127.0.0.1', false],
            [ScopeType::Url, 'http://[::1]/', false],
            [ScopeType::Url, 'http://169.254.169.254/latest/meta-data', false],
            [ScopeType::Ip, '203.0.113.10', true],
            [ScopeType::Ip, '192.168.1.0/24', true],
            [ScopeType::Ip, '2001:db8::1', true],
            [ScopeType::Ip, '10.0.0.0/8', false],
            [ScopeType::Ip, '203.0.113.10/33', false],
            [ScopeType::Ip, '203.0.113.10/abc', false],
            [ScopeType::Ip, '999.1.1.1', false],
            [ScopeType::Ip, '127.0.0.1', false],
            [ScopeType::Ip, '::1', false],
            [ScopeType::Repository, 'https://git.example.com/team/project', true],
            [ScopeType::Repository, 'git@git.example.com:team/project.git', true],
            [ScopeType::Repository, 'https://token@git.example.com/team/project', false],
            [ScopeType::Repository, 'git@git.example.com:team/project; rm -rf /', false],
            [ScopeType::Application, 'com.example.app', true],
            [ScopeType::Application, 'Réservation mobile 2', true],
            [ScopeType::Application, '<script>', false],
        ];
        foreach ($targets as $target) {
            yield $target[0]->value.' '.$target[1] => $target;
        }
    }

    /** @return list<string> */
    private function enabledTransitions(Engagement $mission): array
    {
        $workflow = self::getContainer()->get('state_machine.mission');

        return array_map(static fn (Transition $transition): string => $transition->getName(), array_values($workflow->getEnabledTransitions($mission)));
    }

    private function mission(EngagementStatus $status): Engagement
    {
        $offer = (new ServicePackage())->setPrice('1000.000')->setDurationDays(5);

        return (new Engagement(new User(), $offer, new \DateTimeImmutable()))
            ->setStatus($status)
            ->setResearcher((new Researcher(new User()))->setStatus(ResearcherStatus::Approved))
            ->setAuthorizationAccepted(true)
            ->addScope((new Scope())->setType(ScopeType::Url)->setValue('https://shop.example.com'));
    }
}
