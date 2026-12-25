<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Subscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Subscription>
 */
final class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    public function save(Subscription $subscription): void
    {
        $this->getEntityManager()->persist($subscription);
        $this->getEntityManager()->flush();
    }

    public function findByUser(User $user): ?Subscription
    {
        /** @var Subscription|null $subscription */
        $subscription = $this->findOneBy(['user' => $user]);

        return $subscription;
    }

    public function findByMollieCustomerId(string $mollieCustomerId): ?Subscription
    {
        /** @var Subscription|null $subscription */
        $subscription = $this->findOneBy(['mollieCustomerId' => $mollieCustomerId]);

        return $subscription;
    }

    /** @return list<Subscription> */
    public function findBillable(): array
    {
        /** @var list<Subscription> $result */
        $result = $this->findBy(['status' => [Subscription::STATUS_ACTIVE, Subscription::STATUS_PAST_DUE, Subscription::STATUS_CANCELED]]);

        return $result;
    }

    public function adminCountByStatus(?string $status = null): int
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->select('COUNT(s.id)');

        if ($status !== null && $status !== '') {
            $queryBuilder->andWhere('s.status = :status')->setParameter('status', $status);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    /** @return list<Subscription> */
    public function adminList(?string $status, int $limit, int $offset): array
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->orderBy('s.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($status !== null && $status !== '') {
            $queryBuilder->andWhere('s.status = :status')->setParameter('status', $status);
        }

        /** @var list<Subscription> $result */
        $result = $queryBuilder->getQuery()->getResult();

        return $result;
    }
}
