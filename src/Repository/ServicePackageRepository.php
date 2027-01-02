<?php

namespace App\Repository;

use App\Entity\Engagement;
use App\Entity\Researcher;
use App\Entity\Review;
use App\Entity\ServicePackage;
use App\Enum\OfferSort;
use App\Form\Model\OfferSearch;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ServicePackage>
 *
 * @phpstan-type CatalogueRow array{offer: ServicePackage, rating: string|null, reviews: int}
 */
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
            $builder->andWhere('p.title LIKE :search')->setParameter('search', $this->contains($search));
        }
        if ($categoryId > 0) {
            $builder->andWhere('c.id = :category')->setParameter('category', $categoryId);
        }
        if (null !== $active) {
            $builder->andWhere('p.isActive = :active')->setParameter('active', $active);
        }

        return $builder->getQuery();
    }

    /**
     * The public catalogue: visible offers with their average rating (CL-03, SEC-02).
     * Values are bound parameters and the sort comes from a fixed list.
     *
     * @return Query<int, CatalogueRow>
     */
    public function searchOffers(OfferSearch $search): Query
    {
        $builder = $this->createCatalogueQueryBuilder();

        if (null !== $search->keyword) {
            $builder->andWhere('p.title LIKE :keyword OR p.description LIKE :keyword')
                ->setParameter('keyword', $this->contains($search->keyword));
        }
        if (null !== $search->category) {
            $builder->andWhere('p.category = :category')->setParameter('category', $search->category);
        }
        if (null !== $search->maxPrice) {
            $builder->andWhere('p.price <= :maxPrice')->setParameter('maxPrice', $search->maxPrice);
        }
        if (null !== $search->maxDays) {
            $builder->andWhere('p.durationDays <= :maxDays')->setParameter('maxDays', $search->maxDays);
        }
        if (null !== $search->minRating) {
            $builder->having('AVG(r.rating) >= :minRating')->setParameter('minRating', $search->minRating);
        }

        [$column, $direction] = ($search->sort ?? OfferSort::Title)->orderBy();

        // The id settles equal values, so an offer never appears on two pages.
        return $builder->orderBy($column, $direction)->addOrderBy('p.id', 'ASC')->getQuery();
    }

    /** @return list<CatalogueRow> */
    public function findBestRated(int $limit): array
    {
        return $this->createCatalogueQueryBuilder()
            ->orderBy('rating', 'DESC')
            ->addOrderBy('reviews', 'DESC')
            ->addOrderBy('p.title', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return CatalogueRow|null */
    public function findVisible(int $id): ?array
    {
        return $this->createCatalogueQueryBuilder()
            ->andWhere('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @param list<int> $ids
     *
     * @return array<int, ServicePackage> Indexed by id, without the hidden ones
     */
    public function findVisibleByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        return $this->createQueryBuilder('p', 'p.id')
            ->addSelect('c')
            ->join('p.category', 'c')
            ->where('p.isActive = true')
            ->andWhere('p.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();
    }

    /** @return list<CatalogueRow> */
    public function findVisibleByResearcher(Researcher $researcher): array
    {
        return $this->createCatalogueQueryBuilder()
            ->andWhere(':researcher MEMBER OF p.researchers')
            ->setParameter('researcher', $researcher)
            ->orderBy('p.title', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** Category and ratings are loaded in the same query: no extra query per offer. Only published reviews count. */
    private function createCatalogueQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->select('p AS offer', 'c', 'AVG(r.rating) AS rating', 'COUNT(r.id) AS reviews')
            ->join('p.category', 'c')
            ->leftJoin(Engagement::class, 'e', Join::WITH, 'e.package = p')
            ->leftJoin(Review::class, 'r', Join::WITH, 'r.engagement = e AND r.isPublished = true')
            ->where('p.isActive = true')
            ->groupBy('p.id, c.id');
    }

    /** % and _ are wildcards in LIKE: escaped, they are searched like any other character. */
    private function contains(string $text): string
    {
        return '%'.addcslashes($text, '%_\\').'%';
    }
}
