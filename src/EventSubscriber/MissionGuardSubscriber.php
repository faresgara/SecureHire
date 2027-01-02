<?php

namespace App\EventSubscriber;

use App\Entity\Engagement;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\GuardEvent;

/** What must be true before a mission moves on, whoever asks. Who may ask is the job of the voters. */
final class MissionGuardSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'workflow.mission.guard.accept' => 'requireApprovedResearcher',
            'workflow.mission.guard.decline' => 'requireResearcher',
            'workflow.mission.guard.start' => 'requireAuthorisedTargets',
        ];
    }

    public function requireApprovedResearcher(GuardEvent $event): void
    {
        if (true !== $this->mission($event)->getResearcher()?->isApproved()) {
            $event->setBlocked(true, 'This mission needs an approved researcher.');
        }
    }

    public function requireResearcher(GuardEvent $event): void
    {
        if (null === $this->mission($event)->getResearcher()) {
            $event->setBlocked(true, 'Nobody is assigned to this mission.');
        }
    }

    /** Testing a system without permission is illegal: no target or no authorisation, no start. */
    public function requireAuthorisedTargets(GuardEvent $event): void
    {
        $mission = $this->mission($event);
        if ($mission->getScopes()->isEmpty() || !$mission->isAuthorizationAccepted()) {
            $event->setBlocked(true, 'The client must list the targets and authorise the tests.');
        }
    }

    private function mission(GuardEvent $event): Engagement
    {
        $mission = $event->getSubject();
        if (!$mission instanceof Engagement) {
            throw new \LogicException('The mission workflow only handles missions.');
        }

        return $mission;
    }
}
