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

    /**
     * Stufe 2/3: importierte Places mit Platzhalter- oder Wiki-gesourced
     * Beschreibung (ohne Q-ID wird der Proximitaets-Fallback versucht).
     * Kandidaten fuer die Wiki-Textanreicherung.
     *
     * @return list<Place>
     */
    public function findImportedWithWikidataAndMissingDescription(Destination $destination, int $limit = 20): array
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.destination = :destination')
            ->andWhere('p.manualOverride = false')
            ->andWhere(
                'p.descriptionSourceKey IS NULL OR p.description LIKE :placeholder OR p.descriptionSourceKey IN (:wiki, :wikipedia)',
            )
            ->orderBy('p.name', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('destination', $destination)
            ->setParameter('placeholder', '%Aus OpenStreetMap importierter Ort%')
            ->setParameter('wiki', DataSource::WIKIDATA)
            ->setParameter('wikipedia', DataSource::WIKIPEDIA);

        /** @var list<Place> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    /**
     * Flagship-Ort fuer den Titelbild-Backfill (DestinationImageService):
     * der aelteste redaktionell gepflegte, veroeffentlichte Ort aus den
     * Sehenswuerdigkeits-Kategorien (SightCategories) mit Wikidata-ID.
     * Stolpersteine, Gedenktafeln und Gedenksteine bleiben ausgeschlossen,
     * weil sie als Titelbild ungeeignet sind; die deterministische
     * ID-Reihenfolge haelt aufeinanderfolgende Laeufe stabil.
     */
    public function findFlagshipForDestinationImage(Destination $destination): ?Place
    {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.destination = :destination')
            ->andWhere('p.published = true')
            ->andWhere('p.manualOverride = true')
            ->andWhere('p.category IN (:categories)')
            ->andWhere('p.wikidataId IS NOT NULL')
            ->andWhere('p.name NOT LIKE :stolperstein')
            ->andWhere('p.name NOT LIKE :gedenktafel')
            ->andWhere('p.name NOT LIKE :gedenkstein')
            ->orderBy('p.id', 'ASC')
            ->setMaxResults(1)
            ->setParameter('destination', $destination)
            ->setParameter('categories', \App\Tourism\SightCategories::all())
            ->setParameter('stolperstein', '%Stolperstein%')
            ->setParameter('gedenktafel', '%Gedenktafel%')
            ->setParameter('gedenkstein', '%Gedenkstein%');

        /** @var list<Place> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result[0] ?? null;
    }

    public function countWithImage(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.imageUrl IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
