<?php

namespace App\Repository;

use App\Entity\ServicePackage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<ServicePackage> */
final class ServicePackageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ServicePackage::class);
    }

    /**
     * Every value is a bound parameter: the database receives it as data, never as SQL (SEC-02).
     *
     * @return Query<int, ServicePackage>
     */
    public function createAdminListQuery(string $search, int $categoryId, ?bool $active): Query
    {
        $builder = $this->createQueryBuilder('p')
            ->addSelect('c')
            ->join('p.category', 'c')
            ->orderBy('p.title', 'ASC');

        if ('' !== $search) {
            // % and _ are wildcards in LIKE: escaped, they are searched like any other character.
            $builder->andWhere('p.title LIKE :search')->setParameter('search', '%'.addcslashes($search, '%_\\').'%');
        }
        if ($categoryId > 0) {
            $builder->andWhere('c.id = :category')->setParameter('category', $categoryId);
        }
        if (null !== $active) {
            $builder->andWhere('p.isActive = :active')->setParameter('active', $active);
        }

        return $builder->getQuery();
    }
}
