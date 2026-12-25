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
     * Admin-Liste der Nutzer inkl. Abo-Status (LEFT JOIN, ein Abo je Nutzer).
     *
     * @return array<int, array{user: User, subscription: ?Subscription}>
     */
    public function adminList(?string $query, int $limit, int $offset): array
    {
        $queryBuilder = $this->createQueryBuilder('u')
            ->leftJoin(Subscription::class, 's', 'WITH', 's.user = u')
            ->orderBy('u.id', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($query !== null && $query !== '') {
            $queryBuilder->andWhere('LOWER(u.email) LIKE :query')
                ->setParameter('query', '%' . mb_strtolower($query) . '%');
        }

        $result = $queryBuilder->select('u', 's')->getQuery()->getResult();

        $entries = [];
        foreach ($result as $row) {
            $entries[] = \is_array($row)
                ? ['user' => $row[0], 'subscription' => $row[1] ?? null]
                : ['user' => $row, 'subscription' => null];
        }

        return $entries;
    }
}
