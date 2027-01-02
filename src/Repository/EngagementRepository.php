<?php

namespace App\Repository;

use App\Entity\Engagement;
use App\Entity\User;
use App\Enum\EngagementStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Engagement> */
final class EngagementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Engagement::class);
    }

    /** @return Query<int, Engagement> */
    public function createClientListQuery(User $client, ?EngagementStatus $status): Query
    {
        $builder = $this->createQueryBuilder('m')
            ->addSelect('p', 'r', 'u')
            ->join('m.package', 'p')
            ->leftJoin('m.researcher', 'r')
            ->leftJoin('r.user', 'u')
            ->where('m.client = :client')
            ->setParameter('client', $client)
            ->orderBy('m.createdAt', 'DESC')
            ->addOrderBy('m.id', 'DESC');
        if (null !== $status) {
            $builder->andWhere('m.status = :status')->setParameter('status', $status);
        }

        return $builder->getQuery();
    }
}
