<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Trip;
use App\Entity\TripDay;
use App\Entity\TripRouteSegment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TripRouteSegment>
 */
final class TripRouteSegmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TripRouteSegment::class);
    }

    /** @return list<TripRouteSegment> */
    public function findByDay(TripDay $day): array
    {
        /** @var list<TripRouteSegment> $result */
        $result = $this->findBy(['day' => $day]);

        return $result;
    }

    /** @return list<TripRouteSegment> */
    public function findByTrip(Trip $trip): array
    {
        /** @var list<TripRouteSegment> $result */
        $result = $this->createQueryBuilder('segment')
            ->join('segment.day', 'day')
            ->where('day.trip = :trip')
            ->setParameter('trip', $trip)
            ->getQuery()
            ->getResult();

        return $result;
    }

    public function removeForDay(TripDay $day): void
    {
        foreach ($this->findByDay($day) as $segment) {
            $this->getEntityManager()->remove($segment);
        }
    }
}
