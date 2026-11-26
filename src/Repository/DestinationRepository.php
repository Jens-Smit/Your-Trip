<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Destination;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Destination>
 */
final class DestinationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Destination::class);
    }

    public function save(Destination $destination): void
    {
        $this->getEntityManager()->persist($destination);
        $this->getEntityManager()->flush();
    }

    /** @return list<Destination> */
    public function findPublished(): array
    {
        /** @var list<Destination> $result */
        $result = $this->findBy(['published' => true], ['name' => 'ASC']);

        return $result;
    }

    public function findOneBySlug(string $slug): ?Destination
    {
        return $this->findOneBy(['slug' => $slug, 'published' => true]);
    }
}
