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

    public function countForOffer(int $offerId): int
    {
        /** @var int $count */
        $count = $this->count(['offer' => $offerId]);

        return $count;
    }
}
