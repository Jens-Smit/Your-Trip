<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TripActivity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TripActivity>
 */
final class TripActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TripActivity::class);
    }

    public function save(TripActivity $activity): void
    {
        $this->getEntityManager()->persist($activity);
        $this->getEntityManager()->flush();
    }

    /** RI-4: aggregierter Zaehler je Planelement-Art (z. B. Mahlzeiten). */
    public function countByKind(string $kind): int
    {
        return $this->count(['kind' => $kind]);
    }

    public function remove(TripActivity $activity): void
    {
        $this->getEntityManager()->remove($activity);
        $this->getEntityManager()->flush();
    }
}
