<?php

namespace App\Repository;

use App\Entity\Engagement;
use App\Entity\Finding;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Finding> */
final class FindingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Finding::class);
    }

    /**
     * What the client may read: findings stay hidden until the report is delivered.
     *
     * @return list<Finding>
     */
    public function findPublished(Engagement $mission): array
    {
        return $this->findBy(['engagement' => $mission, 'isPublished' => true], ['cvssScore' => 'DESC', 'id' => 'ASC']);
    }
}
