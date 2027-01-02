<?php

namespace App\Repository;

use App\Entity\Researcher;
use App\Entity\ServicePackage;
use App\Enum\ResearcherStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Researcher> */
final class ResearcherRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Researcher::class);
    }

    /**
     * Researchers a client can choose for this offer.
     *
     * @return list<Researcher>
     */
    public function findPublicByOffer(ServicePackage $offer): array
    {
        return $this->createPublicQueryBuilder()
            ->andWhere(':offer MEMBER OF r.packages')
            ->setParameter('offer', $offer)
            ->orderBy('u.firstName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findPublic(int $id): ?Researcher
    {
        return $this->createPublicQueryBuilder()
            ->andWhere('r.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** Approved, and with an account that is not blocked. Everybody else stays invisible. */
    private function createPublicQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('r')
            ->addSelect('u')
            ->join('r.user', 'u')
            ->where('r.status = :approved')
            ->andWhere('u.isActive = true')
            ->setParameter('approved', ResearcherStatus::Approved);
    }
}
