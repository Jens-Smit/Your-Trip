<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Trip;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Trip>
 */
final class TripRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Trip::class);
    }

    public function save(Trip $trip): void
    {
        $this->getEntityManager()->persist($trip);
        $this->getEntityManager()->flush();
    }

    /** @return list<Trip> */
    public function findByUser(User $user): array
    {
        /** @var list<Trip> $result */
        $result = $this->findBy(['user' => $user], ['createdAt' => 'DESC']);

        return $result;
    }

    /** PB-6: Zahl der gespeicherten Reisen eines Nutzers (Free-Tier-Limit). */
    public function countByUser(User $user): int
    {
        return $this->count(['user' => $user]);
    }
}
