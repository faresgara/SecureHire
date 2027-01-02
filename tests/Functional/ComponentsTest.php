<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\ServicePackage;
use App\Enum\EngagementStatus;
use App\Enum\Severity;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Environment;

/** The shared pieces of the interface, including those that no page uses yet. */
final class ComponentsTest extends KernelTestCase
{
    #[DataProvider('timelines')]
    public function testTheTimelineShowsHowFarTheMissionIs(EngagementStatus $status, int $done): void
    {
        $timeline = $this->renderComponent('_mission_timeline', ['status' => $status]);

        self::assertCount(5, $timeline->filter('li'));
        self::assertCount($done, $timeline->filter('li.done'));
        self::assertSame($status->label(), $timeline->filter('[aria-current="step"]')->text());
    }

    /** @return iterable<string, array{EngagementStatus, int}> */
    public static function timelines(): iterable
    {
        yield 'just booked' => [EngagementStatus::Pending, 1];
        yield 'being tested' => [EngagementStatus::InProgress, 3];
        yield 'finished' => [EngagementStatus::Closed, 5];
    }

    public function testACancelledMissionHasNoTimeline(): void
    {
        $component = $this->renderComponent('_mission_timeline', ['status' => EngagementStatus::Cancelled]);

        self::assertCount(0, $component->filter('li'));
        self::assertStringContainsString('cancelled', $component->text());
    }

    public function testBadgesAlwaysSayTheirMeaningInWords(): void
    {
        foreach (EngagementStatus::cases() as $status) {
            self::assertSame($status->label(), $this->renderComponent('_status_badge', ['status' => $status])->text());
        }
        foreach (Severity::cases() as $severity) {
            self::assertSame($severity->label(), $this->renderComponent('_severity_badge', ['severity' => $severity])->text());
        }
    }

    public function testTheOfferCardEscapesItsContent(): void
    {
        $offer = (new ServicePackage())
            ->setTitle('<script>alert(1)</script>')
            ->setPrice('1500.500')
            ->setDurationDays(1)
            ->setCategory((new Category())->setName('Web'));
        (new \ReflectionProperty($offer, 'id'))->setValue($offer, 7);
        $card = $this->renderComponent('_offer_card', ['offer' => $offer, 'rating' => '4.5000', 'reviews' => 2]);

        self::assertCount(0, $card->filter('script'));
        self::assertSame('<script>alert(1)</script>', $card->filter('h3')->text());
        self::assertStringContainsString('4.5 out of 5, (2 reviews)', $card->text());
        self::assertStringContainsString('1,500.500 TND', $card->text());
        self::assertStringEndsWith('1 day', $card->text());
    }

    /** @param array<string, mixed> $context */
    private function renderComponent(string $name, array $context): Crawler
    {
        return new Crawler(self::getContainer()->get(Environment::class)->render("components/$name.html.twig", $context));
    }
}
