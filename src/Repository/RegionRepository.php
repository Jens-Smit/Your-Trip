<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Country;
use App\Entity\Region;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Region>
 */
final class RegionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Region::class);
    }

    public function save(Region $region): void
    {
        $this->getEntityManager()->persist($region);
        $this->getEntityManager()->flush();
    }

    public function findOneByGeonamesId(int $geonamesId): ?Region
    {
        return $this->findOneBy(['geonamesId' => $geonamesId]);
    }

    /** @return list<Region> */
    public function findByCountryOrderedByName(Country $country): array
    {
        /** @var list<Region> $result */
        $result = $this->findBy(['country' => $country], ['name' => 'ASC']);

        return $result;
    }
}
