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

        if ($offer === null || !$this->isAdvertised($offer)) {
            return null;
        }

        return $offer;
    }

    /** @return list<AffiliateOffer> */
    public function findAdvertisedTransportForDestination(\App\Entity\Destination $destination, int $limit = 3): array
    {
        $offers = $this->findAdvertisedForDestination($destination, 50);

        $transport = array_values(array_filter(
            $offers,
            static fn (AffiliateOffer $offer) => $offer->getContext() === AffiliateOffer::CONTEXT_TRANSPORT,
        ));

        return array_slice($transport, 0, $limit);
    }

    public function isAdvertised(AffiliateOffer $offer): bool
    {
        return $offer->isActive()
            && $offer->getPartner()->isOperational()
            && !$offer->isExpired(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
    }

    /**
     * AP-8: duplicate detection per partner and canonical target URL.
     */
    public function findDuplicate(\App\Entity\AffiliatePartner $partner, string $targetUrl, ?int $excludeOfferId = null): ?AffiliateOffer
    {
        $queryBuilder = $this->createQueryBuilder('o')
            ->andWhere('o.partner = :partner')
            ->andWhere('o.targetUrl = :targetUrl')
            ->setParameter('partner', $partner)
            ->setParameter('targetUrl', $targetUrl)
            ->setMaxResults(1);

        if ($excludeOfferId !== null) {
            $queryBuilder
                ->andWhere('o.id != :excludeOfferId')
                ->setParameter('excludeOfferId', $excludeOfferId);
        }

        /** @var AffiliateOffer|null $offer */
        $offer = $queryBuilder->getQuery()->getOneOrNullResult();

        return $offer;
    }

    /**
     * @return list<AffiliateOffer>
     */
    public function findAdvertisedForDestination(\App\Entity\Destination $destination, int $limit = 3): array
    {
        /** @var list<AffiliateOffer> $offers */
        $offers = $this->createQueryBuilder('o')
            ->andWhere('o.destination = :destination')
            ->andWhere('o.active = true')
            ->setParameter('destination', $destination)
            ->orderBy('o.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return array_values(array_filter($offers, $this->isAdvertised(...)));
    }
}
