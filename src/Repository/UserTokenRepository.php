<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserToken;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserToken>
 */
final class UserTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserToken::class);
    }

    public function save(UserToken $token): void
    {
        $this->getEntityManager()->persist($token);
        $this->getEntityManager()->flush();
    }

    public function findValid(string $selector, string $purpose): ?UserToken
    {
        /** @var UserToken|null $token */
        $token = $this->findOneBy(['selector' => $selector, 'purpose' => $purpose]);

        if ($token === null || $token->isUsed() || $token->isExpired()) {
            return null;
        }

        return $token;
    }

    public function invalidateAllFor(User $user, string $purpose): void
    {
        foreach ($this->findBy(['user' => $user, 'purpose' => $purpose]) as $token) {
            if (!$token->isUsed()) {
                $token->markUsed();
            }
        }

        $this->getEntityManager()->flush();
    }

    public function purgeExpired(): int
    {
        $count = $this->createQueryBuilder('t')
            ->delete()
            ->where('t.expiresAt < :now')
            ->setParameter('now', new \DateTimeImmutable('now', new \DateTimeZone('UTC')))
            ->getQuery()
            ->execute();

        return is_int($count) ? $count : 0;
    }
}
