<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GeoImportRun;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GeoImportRun>
 */
class GeoImportRunRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GeoImportRun::class);
    }

    /**
     * Phase 6: Laufstatistik je Datenquelle (Erfolg/Fehlschlag) fuer die
     * Fehlerquote je Provider; nur aggregierte Zaehler.
     *
     * @return list<array{source: string, status: string, runs: int}>
     */
    public function countRunsByStatusPerSource(?\DateTimeImmutable $since = null): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->select('r.sourceKey AS source, r.status AS status, COUNT(r.id) AS runs')
            ->groupBy('r.sourceKey', 'r.status')
            ->orderBy('r.sourceKey', 'ASC');

        if ($since !== null) {
            $queryBuilder->andWhere('r.startedAt >= :since')->setParameter('since', $since);
        }

        /** @var list<array{source: string, status: string, runs: int}> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }

    public function save(GeoImportRun $run): void
    {
        $this->getEntityManager()->persist($run);
        $this->getEntityManager()->flush();
    }

    /** @return list<GeoImportRun> */
    public function findRecent(int $limit = 50): array
    {
        /** @var list<GeoImportRun> $result */
        $result = $this->findBy([], ['startedAt' => 'DESC'], $limit);

        return $result;
    }

    /**
     * @return list<GeoImportRun>
     */
    public function findFailed(): array
    {
        /** @var list<GeoImportRun> $result */
        $result = $this->findBy(['status' => GeoImportRun::STATUS_FAILED], ['startedAt' => 'DESC']);

        return $result;
    }
}
