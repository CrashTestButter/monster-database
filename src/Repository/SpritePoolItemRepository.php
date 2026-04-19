<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\SpritePoolItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SpritePoolItem>
 */
class SpritePoolItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SpritePoolItem::class);
    }

    /**
     * @return SpritePoolItem[]
     */
    public function findAvailable(?string $sessionToken = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->where('s.claimedBy IS NULL')
            ->andWhere('s.expiresAt IS NULL OR s.expiresAt > :now')
            ->setParameter('now', new \DateTimeImmutable());

        if ($sessionToken) {
            $qb->andWhere('s.shared = true OR s.sessionToken = :token')
                ->setParameter('token', $sessionToken);
        } else {
            $qb->andWhere('s.shared = true');
        }

        return $qb->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function deleteExpired(): int
    {
        return $this->createQueryBuilder('s')
            ->delete()
            ->where('s.expiresAt IS NOT NULL AND s.expiresAt < :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->getQuery()
            ->execute();
    }
}
