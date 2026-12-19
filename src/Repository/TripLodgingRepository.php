<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Trip;
use App\Entity\TripLodging;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TripLodging>
 */
final class TripLodgingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TripLodging::class);
    }

    public function save(TripLodging $lodging): void
    {
        $this->getEntityManager()->persist($lodging);
        $this->getEntityManager()->flush();
    }

    public function remove(TripLodging $lodging): void
    {
        $this->getEntityManager()->remove($lodging);
        $this->getEntityManager()->flush();
    }

    /** RI-1: Stufe 1 erlaubt genau eine aktive Unterkunft je Reise. */
    public function findOneByTrip(Trip $trip): ?TripLodging
    {
        /** @var TripLodging|null $result */
        $result = $this->findOneBy(['trip' => $trip]);

        return $result;
    }
}
