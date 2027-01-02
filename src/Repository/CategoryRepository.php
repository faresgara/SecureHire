<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Category> */
final class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /** @return Query<int, array{category: Category, offers: int}> */
    public function createListQuery(): Query
    {
        return $this->createQueryBuilder('c')
            ->select('c AS category', 'COUNT(p.id) AS offers')
            ->leftJoin('c.packages', 'p')
            ->groupBy('c.id')
            ->orderBy('c.name', 'ASC')
            ->getQuery();
    }

    /**
     * Categories a visitor can browse: those with at least one visible offer.
     *
     * @return list<array{category: Category, offers: int}>
     */
    public function findWithVisibleOffers(): array
    {
        return $this->createQueryBuilder('c')
            ->select('c AS category', 'COUNT(p.id) AS offers')
            ->join('c.packages', 'p', Join::WITH, 'p.isActive = true')
            ->groupBy('c.id')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
