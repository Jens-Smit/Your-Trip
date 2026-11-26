<?php

declare(strict_types=1);

namespace App\Repository;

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
}
