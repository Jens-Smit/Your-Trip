<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AffiliatePartner;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AffiliatePartner>
 */
final class AffiliatePartnerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AffiliatePartner::class);
    }

    public function save(AffiliatePartner $partner): void
    {
        $this->getEntityManager()->persist($partner);
        $this->getEntityManager()->flush();
    }
}
