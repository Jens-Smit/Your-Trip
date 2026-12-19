<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Destination;
use App\Entity\TransitStop;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TransitStop>
 */
final class TransitStopRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TransitStop::class);
    }

    public function save(TransitStop $stop): void
    {
        $this->getEntityManager()->persist($stop);
        $this->getEntityManager()->flush();
    }

    /** @return list<TransitStop> */
    public function findByDestinationOrderedByName(Destination $destination): array
    {
        /** @var list<TransitStop> $result */
        $result = $this->findBy(['destination' => $destination], ['name' => 'ASC']);

        return $result;
    }

    public function findOneByDestinationAndExternalId(Destination $destination, string $externalId): ?TransitStop
    {
        /** @var TransitStop|null $result */
        $result = $this->findOneBy(['destination' => $destination, 'externalId' => $externalId]);

        return $result;
    }

    public function countForDestination(Destination $destination): int
    {
        return $this->count(['destination' => $destination]);
    }
}
