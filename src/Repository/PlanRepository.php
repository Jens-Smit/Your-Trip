<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Plan;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Plan>
 */
final class PlanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Plan::class);
    }

    public function save(Plan $plan): void
    {
        $this->getEntityManager()->persist($plan);
        $this->getEntityManager()->flush();
    }

    public function findByKey(string $key): ?Plan
    {
        /** @var Plan|null $plan */
        $plan = $this->findOneBy(['key' => $key]);

        return $plan;
    }

    /** @return list<Plan> */
    public function findActiveOrdered(): array
    {
        /** @var list<Plan> $result */
        $result = $this->findBy(['active' => true], ['sortOrder' => 'ASC']);

        return $result;
    }
}
