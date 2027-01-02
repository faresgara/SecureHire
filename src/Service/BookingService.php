<?php

namespace App\Service;

use App\Entity\Engagement;
use App\Entity\User;
use App\Enum\EngagementStatus;
use App\Form\Model\BookingRequest;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class BookingService
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * One mission per cart line. They are all saved together, or none is.
     *
     * @param list<CartLine> $lines
     */
    public function book(User $client, array $lines): void
    {
        $this->entityManager->wrapInTransaction(function () use ($client, $lines): void {
            foreach ($lines as $line) {
                if (!$line->isReady || null === $line->details?->startDate) {
                    throw new \LogicException('Only complete cart lines can be booked.');
                }

                // The mission copies its price and duration from the offer.
                $mission = (new Engagement($client, $line->offer, $line->details->startDate))
                    ->setResearcher($line->details->researcher)
                    ->setAuthorizationAccepted($line->details->authorizationAccepted);
                foreach ($line->details->scopes as $scope) {
                    $mission->addScope($scope);
                }
                $this->entityManager->persist($mission);
            }
        });
    }

    /** Returns false when the mission was accepted or cancelled in the meantime. */
    public function update(Engagement $mission, BookingRequest $details): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($mission, $details): bool {
            $this->entityManager->refresh($mission, LockMode::PESSIMISTIC_WRITE);
            if (EngagementStatus::Pending !== $mission->getStatus() || null === $details->startDate) {
                return false;
            }

            $mission->reschedule($details->startDate)->setAuthorizationAccepted($details->authorizationAccepted);
            foreach ($mission->getScopes()->toArray() as $scope) {
                $mission->removeScope($scope);
            }
            foreach ($details->scopes as $scope) {
                $mission->addScope($scope);
            }

            return true;
        });
    }
}
