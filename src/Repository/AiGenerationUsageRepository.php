<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AiGenerationUsage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AiGenerationUsage>
 */
final class AiGenerationUsageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AiGenerationUsage::class);
    }

    public function save(AiGenerationUsage $usage): void
    {
        $this->getEntityManager()->persist($usage);
        $this->getEntityManager()->flush();
    }

    /** AP-7: bulk delete of usage rows before the given cutoff. */
    public function deleteOlderThan(\DateTimeImmutable $cutoff, EntityManagerInterface $entityManager): int
    {
        $deleted = $entityManager
            ->createQuery('DELETE FROM App\Entity\AiGenerationUsage u WHERE u.createdAt < :cutoff')
            ->setParameter('cutoff', $cutoff)
            ->execute();

        return is_int($deleted) ? $deleted : 0;
    }

    /** @return list<array{purpose: string, usedAi: bool, resultStatus: string, count: int}> */
    public function countByResult(\DateTimeImmutable $since): array
    {
        $rows = $this->createQueryBuilder('u')
            ->select('u.purpose, u.usedAi, u.resultStatus, COUNT(u.id) AS cnt')
            ->where('u.createdAt >= :since')
            ->setParameter('since', $since)
            ->groupBy('u.purpose, u.usedAi, u.resultStatus')
            ->getQuery()
            ->getResult();

        $result = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $purpose = $row['purpose'] ?? null;
            $usedAi = $row['usedAi'] ?? null;
            $resultStatus = $row['resultStatus'] ?? null;
            $count = $row['cnt'] ?? null;
            $result[] = [
                'purpose' => is_string($purpose) ? $purpose : '',
                'usedAi' => is_bool($usedAi) ? $usedAi : false,
                'resultStatus' => is_string($resultStatus) ? $resultStatus : '',
                'count' => is_int($count) ? $count : 0,
            ];
        }

        return $result;
    }
}
