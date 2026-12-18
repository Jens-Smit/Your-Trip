<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\Place;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Place>
 */
final class PlaceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Place::class);
    }

    public function save(Place $place): void
    {
        $this->getEntityManager()->persist($place);
        $this->getEntityManager()->flush();
    }

    public function findOneBySlug(string $slug): ?Place
    {
        return $this->findOneBy(['slug' => $slug, 'published' => true]);
    }

    /** @return list<Place> */
    public function findByDestination(Destination $destination): array
    {
        /** @var list<Place> $result */
        $result = $this->findBy(['destination' => $destination, 'published' => true], ['name' => 'ASC']);

        return $result;
    }

    /**
     * @param list<string> $categories
     *
     * @return list<Place>
     */
    public function findByDestinationAndCategories(Destination $destination, array $categories, int $limit = 20): array
    {
        if ($categories === []) {
            return [];
        }

        /** @var list<Place> $result */
        $result = $this->findBy(
            ['destination' => $destination, 'published' => true, 'category' => $categories],
            ['name' => 'ASC'],
            $limit,
        );

        return $result;
    }

    /** @return list<Place> gastronomy places around the destination */
    public function findGastronomyByDestination(Destination $destination, int $limit = 20): array
    {
        return $this->findByDestinationAndCategories($destination, \App\Tourism\GastronomyCategories::all(), $limit);
    }

    /**
     * @param list<string> $slugs
     *
     * @return list<Place>
     */
    public function findBySlugs(Destination $destination, array $slugs): array
    {
        /** @var list<Place> $result */
        $result = $this->findBy(['destination' => $destination, 'slug' => $slugs]);

        return $result;
    }

    /**
     * Duplicate detection: an imported place (tourist POI) is identified by
     * its source and external identifier within its destination.
     */
    public function findImported(Destination $destination, DataSource $dataSource, string $externalId): ?Place
    {
        return $this->findOneBy([
            'destination' => $destination,
            'dataSource' => $dataSource,
            'externalId' => $externalId,
        ]);
    }

    public function countForDestination(Destination $destination): int
    {
        return $this->count(['destination' => $destination]);
    }
}
