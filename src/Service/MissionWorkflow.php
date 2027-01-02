<?php

namespace App\Service;

use App\Entity\Engagement;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Workflow\WorkflowInterface;

/** The only way to change the status of a mission. */
final readonly class MissionWorkflow
{
    public const CANCEL = 'cancel';

    public function __construct(
        private EntityManagerInterface $entityManager,
        #[Target('mission')]
        private WorkflowInterface $workflow,
    ) {
    }

    /**
     * Returns false when the current status does not allow it.
     * The mission is read again and locked first: if the researcher accepts while the client cancels,
     * the second request waits, then sees the new status.
     */
    public function apply(Engagement $mission, string $transition): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($mission, $transition): bool {
            $this->entityManager->refresh($mission, LockMode::PESSIMISTIC_WRITE);
            if (!$this->workflow->can($mission, $transition)) {
                return false;
            }
            $this->workflow->apply($mission, $transition);

            return true;
        });
    }
}
