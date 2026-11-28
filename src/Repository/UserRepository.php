<?php

declare(strict_types=1);

namespace App\Repository;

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
}
