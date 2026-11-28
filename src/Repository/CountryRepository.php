<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Country;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Country>
 */
final class CountryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Country::class);
    }

    public function save(Country $country): void
    {
        $this->getEntityManager()->persist($country);
        $this->getEntityManager()->flush();
    }

    public function findOneByIsoCode(string $isoCode): ?Country
    {
        return $this->findOneBy(['isoCode' => strtoupper($isoCode)]);
    }

    public function findOneByGeonamesId(int $geonamesId): ?Country
    {
        return $this->findOneBy(['geonamesId' => $geonamesId]);
    }

    /** @return list<Country> */
    public function findAllOrderedByName(): array
    {
        /** @var list<Country> $result */
        $result = $this->findBy([], ['name' => 'ASC']);

        return $result;
    }
}
