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

    public function countSince(\DateTimeImmutable $since): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.createdAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<TripPlanningSession> */
    public function findExpired(\DateTimeImmutable $now): array
    {
        $result = $this->createQueryBuilder('s')
            ->where('s.expiresAt <= :now')
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();

        return array_values(array_filter(
            is_array($result) ? $result : [],
            static fn (mixed $session): bool => $session instanceof TripPlanningSession,
        ));
    }
}
