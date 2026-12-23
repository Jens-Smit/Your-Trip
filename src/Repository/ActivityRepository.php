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

    /**
     * SR-4: verbindliche Rangsortierung wie Likes (absteigend),
     * danach rankScore (absteigend), zuletzt Name aufsteigend als
     * stabiler Tie-Breaker.
     *
     * @return list<Activity>
     */
    public function findByDestinationRanked(Destination $destination): array
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->where('a.destination = :destination')
            ->andWhere('a.published = true')
            ->orderBy('a.likeCount', 'DESC')
            ->addOrderBy('a.rankScore', 'DESC')
            ->addOrderBy('a.name', 'ASC')
            ->setParameter('destination', $destination);

        /** @var list<Activity> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    /**
     * M2: activities the AI planner can reference. Only activities with an
     * external identifier are usable as prompt references; manual records
     * without a source id remain visible but not referencable. SR-4: the
     * pool is ranked, so the AI receives the best activities first.
     *
     * @return list<Activity>
     */
    public function findReferencableByDestination(Destination $destination, int $limit = 60): array
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->where('a.destination = :destination')
            ->andWhere('a.externalId IS NOT NULL')
            ->andWhere('a.published = true')
            ->orderBy('a.likeCount', 'DESC')
            ->addOrderBy('a.rankScore', 'DESC')
            ->addOrderBy('a.name', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('destination', $destination);

        /** @var list<Activity> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    public function countForDestination(Destination $destination): int
    {
        return $this->count(['destination' => $destination]);
    }

    public function countPublishedForDestination(Destination $destination): int
    {
        return $this->count(['destination' => $destination, 'published' => true]);
    }

    /**
     * Stufe 2/3: importierte Activities mit Platzhalter- oder Wiki-
     * gesourced Beschreibung (ohne Q-ID wird der Proximitaets-Fallback
     * versucht). Kandidaten fuer die Wiki-Textanreicherung.
     *
     * @return list<Activity>
     */
    public function findImportedWithWikidataAndMissingDescription(Destination $destination, int $limit = 20): array
    {
        $queryBuilder = $this->createQueryBuilder('a')
            ->where('a.destination = :destination')
            ->andWhere('a.manualOverride = false')
            ->andWhere('a.descriptionSourceKey IS NULL OR a.descriptionSourceKey IN (:wiki, :wikipedia)')
            ->orderBy('a.name', 'ASC')
            ->setMaxResults($limit)
            ->setParameter('destination', $destination)
            ->setParameter('wiki', DataSource::WIKIDATA)
            ->setParameter('wikipedia', DataSource::WIKIPEDIA);

        /** @var list<Activity> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    /**
     * Distinct categories actually assigned to activities, optionally
     * limited to one destination. Used to build the category filter
     * dropdown with only relevant options.
     *
     * @return list<string>
     */
    public function findUsedCategories(?Destination $destination = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->select('DISTINCT a.category')
            ->join('a.destination', 'd')
            ->where('d.published = true')
            ->andWhere('a.published = true')
            ->orderBy('a.category', 'ASC');

        if ($destination !== null) {
            $qb->andWhere('a.destination = :destination')->setParameter('destination', $destination);
        }

        /** @var list<string> $result */
        $result = $qb->getQuery()->getSingleColumnResult();

        return $result;
    }

    /**
     * KI-freie Suche über alle gespeicherten Aktivitäten: Teilstring in
     * Aktivitätsname oder Zielname, optional auf eine Destination und/oder
     * Kategorie begrenzt.
     *
     * @return list<Activity>
     */
    public function search(?string $query, ?Destination $destination, ?string $category = null, int $limit = 60): array
    {
        $query = trim((string) $query);
        $category = trim((string) $category);

        $qb = $this->createQueryBuilder('a')
            ->join('a.destination', 'd')
            ->where('d.published = true')
            ->andWhere('a.published = true')
            ->orderBy('a.likeCount', 'DESC')
            ->addOrderBy('a.rankScore', 'DESC')
            ->addOrderBy('a.name', 'ASC')
            ->setMaxResults($limit);

        if ($destination !== null) {
            $qb->andWhere('a.destination = :destination')->setParameter('destination', $destination);
        }

        if ($category !== '') {
            $qb->andWhere('a.category = :category')->setParameter('category', $category);
        }

        if ($query !== '') {
            $pattern = '%' . addcslashes(mb_strtolower($query), '%_') . '%';
            $qb->andWhere($qb->expr()->orX(
                'LOWER(a.name) LIKE :query',
                'LOWER(d.name) LIKE :query',
            ))->setParameter('query', $pattern);
        }

        /** @var list<Activity> $result */
        $result = $qb->getQuery()->getResult();

        return $result;
    }
}
