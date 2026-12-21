<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Destination;
use App\Entity\DestinationLike;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DestinationLike>
 */
final class DestinationLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DestinationLike::class);
    }

    public function findOneByDestinationAndUser(Destination $destination, User $user): ?DestinationLike
    {
        return $this->findOneBy(['destination' => $destination, 'user' => $user]);
    }

    public function save(DestinationLike $like): void
    {
        $this->getEntityManager()->persist($like);
        $this->getEntityManager()->flush();
    }

    public function remove(DestinationLike $like): void
    {
        $this->getEntityManager()->remove($like);
        $this->getEntityManager()->flush();
    }
}
