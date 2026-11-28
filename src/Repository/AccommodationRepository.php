<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Accommodation;
use App\Entity\DataSource;
use App\Entity\Destination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Accommodation>
 */
final class AccommodationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Accommodation::class);
    }

    public function save(Accommodation $accommodation): void
    {
        $this->getEntityManager()->persist($accommodation);
        $this->getEntityManager()->flush();
    }

    /**
     * Duplicate detection: an imported accommodation is identified by its
     * source and external identifier within its destination.
     */
    public function findImported(Destination $destination, DataSource $dataSource, string $externalId): ?Accommodation
    {
        return $this->findOneBy([
            'destination' => $destination,
            'dataSource' => $dataSource,
            'externalId' => $externalId,
        ]);
    }

    /** @return list<Accommodation> */
    public function findByDestinationOrderedByName(Destination $destination): array
    {
        /** @var list<Accommodation> $result */
        $result = $this->findBy(['destination' => $destination], ['name' => 'ASC']);

        return $result;
    }

    public function countForDestination(Destination $destination): int
    {
        return $this->count(['destination' => $destination]);
    }
}
