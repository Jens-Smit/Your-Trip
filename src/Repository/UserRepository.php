<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Subscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    public function findByVerificationTokenHash(string $tokenHash): ?User
    {
        return $this->findOneBy(['verificationTokenHash' => $tokenHash]);
    }

    public function findByPasswordResetTokenHash(string $tokenHash): ?User
    {
        return $this->findOneBy(['passwordResetTokenHash' => $tokenHash]);
    }

    public function adminCountAll(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()->getSingleScalarResult();
    }

    public function adminCountVerified(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.isVerified = :verified')
            ->setParameter('verified', true)
            ->getQuery()->getSingleScalarResult();
    }

    /**
     * Admin-Liste der Nutzer inkl. Abo-Status. Nutzer und Abos werden in
     * zwei getrennten Queries geladen (ein Abo je Nutzer), damit die
     * Objekt-Hydration nicht vom DB-Treiber abhaengt.
     *
     * @return array<int, array{user: User, subscription: Subscription|null}>
     */
    public function adminList(?string $query, int $limit, int $offset): array
    {
        $queryBuilder = $this->createQueryBuilder('u')
            ->orderBy('u.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($query !== null && $query !== '') {
            $queryBuilder->andWhere('LOWER(u.email) LIKE :query')
                ->setParameter('query', '%' . mb_strtolower($query) . '%');
        }

        /** @var list<User> $users */
        $users = $queryBuilder->getQuery()->getResult();

        $subscriptionsByUser = [];
        if ($users !== []) {
            /** @var list<Subscription> $subscriptions */
            $subscriptions = $this->getEntityManager()
                ->getRepository(Subscription::class)
                ->findBy(['user' => $users]);

            foreach ($subscriptions as $subscription) {
                $userId = $subscription->getUser()->getId();
                if ($userId !== null) {
                    $subscriptionsByUser[$userId] = $subscription;
                }
            }
        }

        $entries = [];
        foreach ($users as $user) {
            $entries[] = [
                'user' => $user,
                'subscription' => $subscriptionsByUser[$user->getId()] ?? null,
            ];
        }

        return $entries;
    }
}
