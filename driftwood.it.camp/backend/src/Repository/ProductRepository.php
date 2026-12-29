<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Product> */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /** @return Product[] */
    public function search(?string $category, ?int $min, ?int $max, string $sort, ?int $limit = null, int $offset = 0): array
    {
        $qb = $this->filtered($category, $min, $max)
            ->addSelect('c');

        match ($sort) {
            'price_asc' => $qb->orderBy('p.price', 'ASC'),
            'price_desc' => $qb->orderBy('p.price', 'DESC'),
            'name' => $qb->orderBy('p.name', 'ASC'),
            default => $qb->orderBy('p.id', 'ASC'),
        };

        if (null !== $limit) {
            $qb->setMaxResults($limit)->setFirstResult($offset);
        }

        return $qb->getQuery()->getResult();
    }

    public function countSearch(?string $category, ?int $min, ?int $max): int
    {
        return (int) $this->filtered($category, $min, $max)
            ->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function filtered(?string $category, ?int $min, ?int $max): \Doctrine\ORM\QueryBuilder
    {
        $qb = $this->createQueryBuilder('p')
            ->join('p.category', 'c');

        if ($category) {
            $qb->andWhere('c.slug = :category')->setParameter('category', $category);
        }
        if (null !== $min) {
            $qb->andWhere('p.price >= :min')->setParameter('min', $min);
        }
        if (null !== $max) {
            $qb->andWhere('p.price <= :max')->setParameter('max', $max);
        }

        return $qb;
    }
}
