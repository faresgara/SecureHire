<?php

namespace App\Repository;

use App\Entity\Review;
use App\Entity\ServicePackage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Review> */
final class ReviewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Review::class);
    }

    /**
     * Published reviews of an offer, newest first. The client and the company are never loaded.
     *
     * @return Query<int, Review>
     */
    public function createPublishedQuery(ServicePackage $offer): Query
    {
        return $this->createQueryBuilder('r')
            ->join('r.engagement', 'e')
            ->where('e.package = :offer')
            ->andWhere('r.isPublished = true')
            ->setParameter('offer', $offer)
            ->orderBy('r.createdAt', 'DESC')
            ->addOrderBy('r.id', 'DESC')
            ->getQuery();
    }
}
