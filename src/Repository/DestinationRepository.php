<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Destination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Destination>
 */
final class DestinationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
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
        $result = $this->findBy(['published' => true], ['name' => 'ASC']);

        return $result;
    }

    /**
     * KI-freie Volltextsuche für die öffentliche Reiseziel-Übersicht:
     * Teilstring-Treffer in Name, Slug, Tagline und Land, optional nach
     * Land gefiltert. Ohne Suchbegriff entspricht das Ergebnis findPublished().
     *
     * @return list<Destination>
     */
    public function searchPublished(?string $query, ?string $country, int $limit = 60): array
    {
        $query = trim((string) $query);
        $country = trim((string) $country);

        $qb = $this->createQueryBuilder('d')
            ->where('d.published = true')
            ->orderBy('d.name', 'ASC')
            ->setMaxResults($limit);

        if ($query !== '') {
            $pattern = '%' . addcslashes(mb_strtolower($query), '%_') . '%';
            $qb->andWhere($qb->expr()->orX(
                'LOWER(d.name) LIKE :query',
                'LOWER(d.slug) LIKE :query',
                'LOWER(d.tagline) LIKE :query',
                'LOWER(d.country) LIKE :query',
            ))->setParameter('query', $pattern);
        }

        if ($country !== '') {
            $qb->andWhere('d.country = :country')->setParameter('country', $country);
        }

        /** @var list<Destination> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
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

        $countries = array_map(static fn (array $row): string => (string) $row['country'], $rows);

        return array_values(array_filter($countries, static fn (string $country): bool => $country !== ''));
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

        $qb = $this->createQueryBuilder('d')
            ->where('d.published = true')
            ->andWhere('UPPER(d.name) = UPPER(:name)')
            ->setParameter('name', $name)
            ->setMaxResults(1);

        /** @var list<Destination> $result */
        $result = $qb->getQuery()->getResult();

        return $result[0] ?? null;
    }

    /**
     * Name-based lookup used by the free-text destination search: exact
     * name match first, then case-insensitive prefix matches.
     *
     * @return list<Destination>
     */
    public function searchByName(string $query, int $limit = 20): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $qb = $this->createQueryBuilder('d')
            ->where('d.published = true')
            ->orderBy('d.name', 'ASC')
            ->setMaxResults($limit);

        $qb->andWhere($qb->expr()->orX(
            'UPPER(d.name) = UPPER(:query)',
            'UPPER(d.slug) = UPPER(:query)',
        ))->setParameter('query', $query);

        /** @var list<Destination> $exact */
        $exact = $qb->getQuery()->getResult();
        if ($exact !== []) {
            return $exact;
        }

        $qb2 = $this->createQueryBuilder('d')
            ->where('d.published = true')
            ->andWhere('UPPER(d.name) LIKE UPPER(:prefix)')
            ->orderBy('d.name', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('prefix', addcslashes($query, '%_') . '%');

        /** @var list<Destination> $result */
        $result = $qb2->getQuery()->getResult();

        return $result;
    }

    public function countAll(): int
    {
        return $this->count([]);
    }
}
