<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GeoImportRun;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GeoImportRun>
 */
final class GeoImportRunRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GeoImportRun::class);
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
