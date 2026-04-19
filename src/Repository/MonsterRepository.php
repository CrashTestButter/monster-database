<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Monster;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Monster>
 */
class MonsterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Monster::class);
    }

    /**
     * @return array{monsters: Monster[], total: int}
     */
    public function findFiltered(
        ?string $search = null,
        ?int $minHp = null,
        ?int $maxHp = null,
        ?string $location = null,
        int $limit = 50,
        int $offset = 0,
        ?int $collectionId = null,
        ?int $minDr = null,
        ?int $maxDr = null,
    ): array {
        $qb = $this->createQueryBuilder('m');

        if ($search !== null && $search !== '') {
            $qb->andWhere('m.name LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($minHp !== null) {
            $qb->andWhere('m.maxHp >= :minHp')
                ->setParameter('minHp', $minHp);
        }

        if ($maxHp !== null) {
            $qb->andWhere('m.maxHp <= :maxHp')
                ->setParameter('maxHp', $maxHp);
        }

        if ($location !== null && $location !== '') {
            $qb->andWhere('m.location LIKE :location')
                ->setParameter('location', '%' . $location . '%');
        }

        if ($collectionId !== null) {
            if ($collectionId === 0) {
                $qb->andWhere('m.collection IS NULL');
            } else {
                $qb->andWhere('m.collection = :collectionId')
                    ->setParameter('collectionId', $collectionId);
            }
        }

        if ($minDr !== null) {
            $qb->andWhere('m.dr >= :minDr')
                ->setParameter('minDr', $minDr);
        }

        if ($maxDr !== null) {
            $qb->andWhere('m.dr <= :maxDr')
                ->setParameter('maxDr', $maxDr);
        }

        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(m.id)')->getQuery()->getSingleScalarResult();

        $monsters = $qb
            ->orderBy('m.id', 'ASC')
            ->setMaxResults(min($limit, 200))
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        return ['monsters' => $monsters, 'total' => $total];
    }

    /**
     * @return Monster[]
     */
    public function findRandomByDrRange(int $minDr, int $maxDr, int $count): array
    {
        $count = max(1, min(8, $count));

        $ids = $this->getEntityManager()->getConnection()->fetchFirstColumn(
            sprintf('SELECT id FROM monster WHERE dr BETWEEN :minDr AND :maxDr ORDER BY RAND() LIMIT %d', $count),
            ['minDr' => $minDr, 'maxDr' => $maxDr],
        );

        return $ids ? $this->findBy(['id' => $ids]) : [];
    }
}
