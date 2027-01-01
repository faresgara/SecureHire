<?php

namespace App\DataFixtures;

use App\Entity\Engagement;
use App\Entity\Finding;
use App\Entity\Researcher;
use App\Entity\Review;
use App\Entity\Scope;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\EngagementStatus;
use App\Enum\ScopeType;
use App\Enum\Severity;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

final class EngagementFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * Client, package, researcher (null = not assigned), status, booked X days ago, starts Y days after booking.
     * Dates are relative to today, so the last 12 months always contain data.
     */
    private const MISSIONS = [
        [0, 0, 0, EngagementStatus::Closed, 355, 7],
        [1, 5, 1, EngagementStatus::Closed, 325, 10],
        [2, 3, 0, EngagementStatus::Closed, 295, 7],
        [3, 6, 1, EngagementStatus::Cancelled, 280, 20],
        [4, 2, 2, EngagementStatus::Closed, 265, 5],
        [5, 1, 5, EngagementStatus::Closed, 235, 8],
        [0, 8, 1, EngagementStatus::Closed, 205, 6],
        [6, 10, 2, EngagementStatus::Closed, 175, 9],
        [1, 0, 2, EngagementStatus::Cancelled, 160, 15],
        [2, 9, 1, EngagementStatus::Closed, 145, 7],
        [3, 0, 0, EngagementStatus::Closed, 115, 10],
        [4, 1, 0, EngagementStatus::Delivered, 85, 8],
        [7, 7, null, EngagementStatus::Cancelled, 70, 14],
        [5, 6, 1, EngagementStatus::Delivered, 60, 10],
        [0, 2, 2, EngagementStatus::Delivered, 45, 7],
        [6, 4, 0, EngagementStatus::InProgress, 25, 20],
        [1, 6, 1, EngagementStatus::InProgress, 20, 14],
        [2, 0, 2, EngagementStatus::InProgress, 15, 12],
        [3, 3, 0, EngagementStatus::Accepted, 18, 25],
        [0, 5, 1, EngagementStatus::Accepted, 10, 16],
        [4, 10, 2, EngagementStatus::Accepted, 8, 15],
        [5, 0, 0, EngagementStatus::Pending, 6, 20],
        [6, 8, 1, EngagementStatus::Pending, 4, 18],
        [0, 1, null, EngagementStatus::Pending, 2, 15],
        [1, 2, null, EngagementStatus::Pending, 1, 12],
    ];

    /** Title, severity, CVSS score, description, recommendation */
    private const FINDINGS = [
        ['SQL injection in the search form', Severity::Critical, '9.8', 'The search term is added directly to the SQL query, which exposes the whole database.', 'Use bound parameters for every query.'],
        ['Invoices of other customers are readable', Severity::High, '7.5', 'Changing the number in the address displays the invoice of another customer.', 'Check the owner of the invoice on the server.'],
        ['Stored script in the comments', Severity::Medium, '6.1', 'A comment containing a script runs in the browser of every reader.', 'Escape comments when displaying them and add a Content Security Policy.'],
        ['Cookies sent without the Secure flag', Severity::Low, '3.1', 'The session cookie can travel over an unencrypted connection.', 'Add the Secure, HttpOnly and SameSite attributes.'],
        ['Server version displayed', Severity::Info, '0.0', 'Response headers reveal the exact version of the web server.', 'Hide the version in the server configuration.'],
        ['Administrator account with a default password', Severity::Critical, '9.1', 'The administration page accepts the password printed in the product manual.', 'Change the password and require a second factor.'],
        ['No limit on login attempts', Severity::High, '7.3', 'Passwords can be guessed without any delay or lockout.', 'Limit attempts per account and per address.'],
        ['Outdated encryption accepted', Severity::Medium, '5.9', 'The server still accepts TLS 1.0 connections.', 'Accept only TLS 1.2 and later.'],
    ];

    /** Rating, comment, published. One per closed mission, the last two missions have none. */
    private const REVIEWS = [
        [5, 'Clear report and very practical advice. Our team fixed everything in two weeks.', true],
        [4, 'Serious work. We would have liked a little more detail on the network diagram.', true],
        [5, 'The researcher explained each problem to our developers.', true],
        [3, 'Good audit, but it started two days late.', true],
        [4, 'Useful and well organised.', true],
        [5, 'Our cloud account is finally under control.', true],
        [2, 'The campaign was not adapted to our staff.', false],
    ];

    public function load(ObjectManager $manager): void
    {
        $closed = 0;
        foreach (self::MISSIONS as $i => [$client, $package, $researcher, $status, $bookedDaysAgo, $startsAfter]) {
            $createdAt = new \DateTimeImmutable(sprintf('-%d days 10:00', $bookedDaysAgo));
            $engagement = (new Engagement(
                $this->getReference('client-'.$client, User::class),
                $this->getReference('package-'.$package, ServicePackage::class),
                $createdAt->modify("+$startsAfter days"),
                $createdAt,
            ))
                ->setStatus($status)
                ->setAuthorizationAccepted(true);
            if (null !== $researcher) {
                $engagement->setResearcher($this->getReference('researcher-'.$researcher, Researcher::class));
            }

            $this->addScopes($engagement, $i);
            $this->addFindings($engagement, $i);
            $manager->persist($engagement);

            if (EngagementStatus::Closed === $status) {
                if (isset(self::REVIEWS[$closed])) {
                    [$rating, $comment, $published] = self::REVIEWS[$closed];
                    $review = new Review($engagement, $engagement->getEndDate()->modify('+5 days 15:00'));
                    $manager->persist($review->setRating($rating)->setComment($comment)->setIsPublished($published));
                }
                ++$closed;
            }
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [CatalogueFixtures::class];
    }

    /** Targets use names and addresses reserved for documentation: they belong to nobody. */
    private function addScopes(Engagement $engagement, int $i): void
    {
        $targets = [
            [ScopeType::Url, sprintf('https://app%d.example.com', $i + 1), 'Test environment only.'],
            [ScopeType::Ip, sprintf('192.0.2.%d', $i + 1), 'Monday to Friday, 08:00 to 18:00.'],
            [ScopeType::Repository, sprintf('https://git.example.com/client/project-%d', $i + 1), null],
            [ScopeType::Application, sprintf('com.example.app%d', $i + 1), 'Build provided by the client.'],
        ];

        foreach ([$i % 4, ($i + 1) % 4] as $index) {
            [$type, $value, $notes] = $targets[$index];
            $engagement->addScope((new Scope())->setType($type)->setValue($value)->setNotes($notes));
        }
    }

    /** Findings exist once the work has started, and are published once the report is delivered. */
    private function addFindings(Engagement $engagement, int $i): void
    {
        $status = $engagement->getStatus();
        $published = \in_array($status, [EngagementStatus::Delivered, EngagementStatus::Closed], true);
        if (!$published && EngagementStatus::InProgress !== $status) {
            return;
        }

        for ($n = 0; $n < 2 + $i % 3; ++$n) {
            [$title, $severity, $score, $description, $recommendation] = self::FINDINGS[($i + $n * 3) % \count(self::FINDINGS)];
            $engagement->addFinding((new Finding())
                ->setTitle($title)
                ->setSeverity($severity)
                ->setCvssScore($score)
                ->setDescription($description)
                ->setRecommendation($recommendation)
                ->setIsPublished($published));
        }
    }
}
