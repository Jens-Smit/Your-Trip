<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AffiliateOffer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AffiliateOffer>
 */
final class AffiliateOfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AffiliateOffer::class);
    }

    public function save(AffiliateOffer $offer): void
    {
        $this->getEntityManager()->persist($offer);
        $this->getEntityManager()->flush();
    }

    public function findActive(int $id): ?AffiliateOffer
    {
        /** @var AffiliateOffer|null $offer */
        $offer = $this->find($id);

        if ($offer === null || !$offer->isActive() || !$offer->getPartner()->isActive()) {
            return null;
        }

        return $offer;
    }
}
