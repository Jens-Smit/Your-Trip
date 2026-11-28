<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Trip;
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

    /**
     * Deletes a user account with all personal data: owned trips with days
     * and activities, tokens and the e-mail references in the affiliate audit
     * log. Public/non-personal data (destinations, places, partners) remains.
     */
    public function deleteUserWithDependencies(User $user): void
    {
        $entityManager = $this->getEntityManager();

        /** @var list<Trip> $trips */
        $trips = $this->getEntityManager()->getRepository(Trip::class)->findBy(['user' => $user]);

        foreach ($trips as $trip) {
            foreach ($trip->getDays() as $day) {
                foreach ($day->getActivities() as $activity) {
                    $entityManager->remove($activity);
                }
                $entityManager->remove($day);
            }
            $entityManager->remove($trip);
        }

        $entityManager
            ->createQuery('UPDATE App\\Entity\\AffiliateAuditLog l SET l.actorEmail = NULL WHERE l.actorEmail = :email')
            ->setParameter('email', $user->getEmail())
            ->execute();

        $entityManager->remove($user);
        $entityManager->flush();
    }
}
