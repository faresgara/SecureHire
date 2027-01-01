<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Engagement;
use App\Entity\ServicePackage;
use App\Entity\User;
use App\Enum\EngagementStatus;
use PHPUnit\Framework\TestCase;

final class EngagementTest extends TestCase
{
    public function testEndDateIsComputedFromTheDuration(): void
    {
        $engagement = $this->book(new \DateTimeImmutable('2027-02-25 14:30'));

        self::assertSame('2027-02-25 00:00', $engagement->getStartDate()->format('Y-m-d H:i'));
        self::assertSame('2027-03-07 00:00', $engagement->getEndDate()->format('Y-m-d H:i'));
    }

    public function testPriceIsFrozenAtBooking(): void
    {
        $package = $this->package();
        $engagement = new Engagement(new User(), $package, new \DateTimeImmutable());

        $package->setPrice('9999.000');

        self::assertSame('1450.500', $engagement->getTotalPrice());
    }

    public function testReschedulingKeepsTheBookedDuration(): void
    {
        $package = $this->package();
        $engagement = new Engagement(new User(), $package, new \DateTimeImmutable('2027-02-01'));
        $package->setDurationDays(30);

        $engagement->reschedule(new \DateTimeImmutable('2027-05-01'));

        self::assertSame('2027-05-11', $engagement->getEndDate()->format('Y-m-d'));
    }

    public function testNewMissionStartsPendingAndUnassigned(): void
    {
        $engagement = $this->book(new \DateTimeImmutable());

        self::assertSame(EngagementStatus::Pending, $engagement->getStatus());
        self::assertNull($engagement->getResearcher());
        self::assertFalse($engagement->isAuthorizationAccepted());
    }

    public function testReferencesAreNotPredictable(): void
    {
        $first = $this->book(new \DateTimeImmutable())->getReference();
        $second = $this->book(new \DateTimeImmutable())->getReference();

        self::assertMatchesRegularExpression('/^SH-\d{4}-[0-9A-F]{8}$/', $first);
        self::assertNotSame($first, $second);
    }

    public function testAnOfferWithoutPriceCannotBeBooked(): void
    {
        $this->expectException(\LogicException::class);

        new Engagement(new User(), new ServicePackage(), new \DateTimeImmutable());
    }

    private function book(\DateTimeImmutable $startDate): Engagement
    {
        return new Engagement(new User(), $this->package(), $startDate);
    }

    private function package(): ServicePackage
    {
        return (new ServicePackage())->setPrice('1450.500')->setDurationDays(10);
    }
}
