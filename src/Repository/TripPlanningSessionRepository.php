<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\TripPlanningSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TripPlanningSession>
 */
final class TripPlanningSessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TripPlanningSession::class);
    }

    public function save(TripPlanningSession $session): void
    {
        $this->getEntityManager()->persist($session);
        $this->getEntityManager()->flush();
    }

    public function findOneByToken(string $token): ?TripPlanningSession
    {
        return $this->findOneBy(['token' => $token]);
    }
}
