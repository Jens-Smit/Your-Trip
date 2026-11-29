<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AffiliateClick;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AffiliateClick>
 */
final class AffiliateClickRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AffiliateClick::class);
    }

    public function save(AffiliateClick $click): void
    {
        $this->getEntityManager()->persist($click);
        $this->getEntityManager()->flush();
    }

    /** AP-11: aggregated, privacy-friendly click counter. */
    public function countSince(\DateTimeImmutable $since): int
    {
        $count = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.clickedAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count;
    }

    public function countForOffer(int $offerId): int
    {
        /** @var int $count */
        $count = $this->count(['offer' => $offerId]);

        return $count;
    }

    public function countForPartner(int $partnerId, ?\DateTimeImmutable $since = null): int
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->join('c.offer', 'o')
            ->where('o.partner = :partnerId')
            ->setParameter('partnerId', $partnerId);

        if ($since !== null) {
            $qb->andWhere('c.clickedAt >= :since')
                ->setParameter('since', $since);
        }

        /** @var int $count */
        $count = $qb->getQuery()->getSingleScalarResult();

        return $count;
    }
}