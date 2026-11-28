<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Activity;
use App\Entity\DataSource;
use App\Entity\Destination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */
final class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activity::class);
    }

    public function save(Activity $activity): void
    {
        $this->getEntityManager()->persist($activity);
        $this->getEntityManager()->flush();
    }

    /**
     * Duplicate detection: an imported activity is identified by its source
     * and external identifier within its destination.
     */
    public function findImported(Destination $destination, DataSource $dataSource, string $externalId): ?Activity
    {
        return $this->findOneBy([
            'destination' => $destination,
            'dataSource' => $dataSource,
            'externalId' => $externalId,
        ]);
    }

    /** @return list<Activity> */
    public function findByDestinationOrderedByName(Destination $destination): array
    {
        /** @var list<Activity> $result */
        $result = $this->findBy(['destination' => $destination], ['name' => 'ASC']);

        return $result;
    }

    public function countForDestination(Destination $destination): int
    {
        return $this->count(['destination' => $destination]);
    }
}
