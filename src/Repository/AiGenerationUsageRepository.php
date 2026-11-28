<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AiGenerationUsage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
}
