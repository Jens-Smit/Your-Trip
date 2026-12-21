<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Geo\TextNormalizer;
use App\Tourism\GastronomyCategories;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Destination>
 */
final class DestinationRepository extends ServiceEntityRepository
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly TextNormalizer $textNormalizer,
    ) {
        parent::__construct($registry, Destination::class);
    }

    public function save(Destination $destination): void
    {
        $this->getEntityManager()->persist($destination);
        $this->getEntityManager()->flush();
    }

    /** @return list<Destination> */
    public function findPublished(): array
    {
        /** @var list<Destination> $result */
        $result = $this->findBy(['published' => true], ['likeCount' => 'DESC', 'rankScore' => 'DESC', 'name' => 'ASC']);

        return $result;
    }

    /**
     * M3: published destinations with coordinates but without any usable
     * planning content (no published place, no activity). These stay stale
     * on purpose and are re-enriched by the scheduler backfill.
     *
     * @return list<Destination>
     */
    public function findPublishedWithoutTouristData(int $limit = 25): array
    {
        $queryBuilder = $this->createQueryBuilder('d')
            ->where('d.published = true')
            ->andWhere('d.latitude IS NOT NULL')
            ->andWhere('d.id NOT IN (SELECT IDENTITY(p.destination) FROM App\Entity\Place p WHERE p.published = true)')
            ->andWhere('d.id NOT IN (SELECT IDENTITY(a.destination) FROM App\Entity\Activity a)')
            ->orderBy('d.name', 'ASC')
            ->setMaxResults($limit);

        /** @var list<Destination> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    /**
     * KI-freie Volltextsuche für die öffentliche Reiseziel-Übersicht:
     * Teilstring-Treffer in Name, Slug, Tagline und Land, optional nach
     * Land gefiltert. Ohne Suchbegriff entspricht das Ergebnis findPublished().
     * Die Suche ist umlaut-tolerant: "Muenchen" findet "München" und
     * umgekehrt; Länder werden über ISO-Code oder Name gefunden.
     *
     * @return list<Destination>
     */
    public function searchPublished(?string $query, ?string $country, int $limit = 60): array
    {
        $query = trim((string) $query);
        $country = trim((string) $country);

        $destinations = $this->findPublished();

        if ($country !== '') {
            $countryIso = $this->textNormalizer->countryIsoCode($country);
            $countryDisplay = $countryIso !== null
                ? $this->textNormalizer->countryDisplayName($countryIso)
                : $country;
            $countryKey = $this->textNormalizer->normalizeSearchKey($countryDisplay);

            $destinations = array_values(array_filter(
                $destinations,
                fn (Destination $d): bool => $this->textNormalizer->normalizeSearchKey($d->getCountry()) === $countryKey,
            ));
        }

        if ($query !== '') {
            $queryKey = $this->textNormalizer->normalizeSearchKey($query);

            $destinations = array_values(array_filter(
                $destinations,
                fn (Destination $d): bool => str_contains($this->textNormalizer->normalizeSearchKey($d->getName()), $queryKey)
                    || str_contains($this->textNormalizer->normalizeSearchKey($d->getSlug()), $queryKey)
                    || str_contains($this->textNormalizer->normalizeSearchKey($d->getTagline()), $queryKey)
                    || str_contains($this->textNormalizer->normalizeSearchKey($d->getCountry()), $queryKey),
            ));
        }

        return array_slice($destinations, 0, $limit);
    }

    /** @return list<string> */
    public function findPublishedCountries(): array
    {
        /** @var list<array{country: string}> $rows */
        $rows = $this->createQueryBuilder('d')
            ->select('DISTINCT d.country AS country')
            ->where('d.published = true')
            ->orderBy('d.country', 'ASC')
            ->getQuery()
            ->getResult();

        $countries = [];
        foreach ($rows as $row) {
            $raw = (string) $row['country'];
            if ($raw === '') {
                continue;
            }
            $display = $this->textNormalizer->countryDisplayName($raw);
            $countries[$display] = $display;
        }

        $result = array_values($countries);
        sort($result);

        return $result;
    }

    public function findOneBySlug(string $slug): ?Destination
    {
        return $this->findOneBy(['slug' => $slug, 'published' => true]);
    }

    public function findOneBySlugIncludingUnpublished(string $slug): ?Destination
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findOneByGeonamesId(int $geonamesId): ?Destination
    {
        return $this->findOneBy(['geonamesId' => $geonamesId]);
    }

    public function findOneByName(string $name): ?Destination
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $normalizedName = $this->textNormalizer->normalizeSearchKey($name);

        foreach ($this->findPublished() as $destination) {
            if ($this->textNormalizer->normalizeSearchKey($destination->getName()) === $normalizedName) {
                return $destination;
            }
        }

        return null;
    }

    /**
     * Name-based lookup used by the free-text destination search: exact
     * name match first, then case-insensitive prefix matches. Umlaut
     * variations ("Luebeck"/"Lübeck") are treated as equivalent.
     *
     * @return list<Destination>
     */
    public function searchByName(string $query, int $limit = 20): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $normalizedQuery = $this->textNormalizer->normalizeSearchKey($query);
        $destinations = $this->findPublished();

        $exact = [];
        foreach ($destinations as $destination) {
            if ($this->textNormalizer->normalizeSearchKey($destination->getName()) === $normalizedQuery
                || $this->textNormalizer->normalizeSearchKey($destination->getSlug()) === $normalizedQuery
            ) {
                $exact[] = $destination;
            }
        }

        if ($exact !== []) {
            return array_slice($exact, 0, $limit);
        }

        $prefix = [];
        foreach ($destinations as $destination) {
            if (str_starts_with($this->textNormalizer->normalizeSearchKey($destination->getName()), $normalizedQuery)) {
                $prefix[] = $destination;
            }
        }

        return array_slice($prefix, 0, $limit);
    }

    public function countAll(): int
    {
        return $this->count([]);
    }

    /**
     * Kandidaten fuer den Bild-Backfill: Destinationen ohne Titelbild,
     * laengst nicht nachgesehen zuerst.
     *
     * @return list<Destination>
     */
    public function findWithoutImage(int $limit = 25): array
    {
        $queryBuilder = $this->createQueryBuilder('d')
            ->where('d.imageUrl IS NULL')
            ->orderBy('d.imageFetchedAt', 'ASC')
            ->setMaxResults($limit);

        /** @var list<Destination> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    public function countPublishedWithImage(): int
    {
        return (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->where('d.published = true')
            ->andWhere('d.imageUrl IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * P1: Daten-Coverage veroeffentlichter Destinationen (aggregierte
     * Zaehler, keine personenbezogenen Daten). Grundlage fuer Admin-Report
     * und `app:metrics:report`: sichtbar machen, wie gut die Plattform mit
     * echten Providerdaten versorgt ist.
     *
     * @return array{
     *     total: int,
     *     with_coordinates: int,
     *     with_places: int,
     *     with_gastronomy: int,
     *     with_activities: int,
     *     with_accommodations: int,
     *     with_wikipedia_description: int,
     *     with_image: int
     * }
     */
    public function dataCoverage(): array
    {
        $gastronomyCategories = GastronomyCategories::all();

        $count = function (string ...$conditions): int {
            $queryBuilder = $this->createQueryBuilder('d')
                ->select('COUNT(d.id)')
                ->where('d.published = true');

            foreach (array_values($conditions) as $condition) {
                $queryBuilder->andWhere($condition);
            }

            return (int) $queryBuilder->getQuery()->getSingleScalarResult();
        };

        $withGastronomy = (int) $this->createQueryBuilder('d')
            ->select('COUNT(DISTINCT d.id)')
            ->innerJoin('d.places', 'g')
            ->where('d.published = true')
            ->andWhere('g.published = true')
            ->andWhere('g.category IN (:gastronomy)')
            ->setParameter('gastronomy', $gastronomyCategories)
            ->getQuery()
            ->getSingleScalarResult();

        $withWikipediaDescription = (int) $this->createQueryBuilder('d')
            ->select('COUNT(d.id)')
            ->innerJoin('d.descriptionDataSource', 'wds')
            ->where('d.published = true')
            ->andWhere('wds.key = :wikipedia')
            ->andWhere("d.description != ''")
            ->setParameter('wikipedia', DataSource::WIKIPEDIA)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total' => $count(),
            'with_coordinates' => $count('d.latitude IS NOT NULL'),
            'with_places' => $count('d.id IN (SELECT IDENTITY(p.destination) FROM App\Entity\Place p WHERE p.published = true)'),
            'with_gastronomy' => $withGastronomy,
            'with_activities' => $count('d.id IN (SELECT IDENTITY(a.destination) FROM App\Entity\Activity a)'),
            'with_accommodations' => $count('d.id IN (SELECT IDENTITY(ac.destination) FROM App\Entity\Accommodation ac)'),
            'with_wikipedia_description' => $withWikipediaDescription,
            'with_image' => $count('d.imageUrl IS NOT NULL'),
        ];
    }
}
