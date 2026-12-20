<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Destination;
use App\Entity\DestinationImage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DestinationImage>
 */
final class DestinationImageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DestinationImage::class);
    }

    public function findOneByUrl(Destination $destination, string $url): ?DestinationImage
    {
        return $this->findOneBy(['destination' => $destination, 'url' => $url]);
    }

    /** @return list<DestinationImage> */
    public function findByDestination(Destination $destination): array
    {
        /** @var list<DestinationImage> $result */
        $result = $this->findBy(['destination' => $destination], ['mainImage' => 'DESC', 'fetchedAt' => 'DESC']);

        return $result;
    }

    /** @return list<DestinationImage> */
    public function findMainImages(Destination $destination): array
    {
        /** @var list<DestinationImage> $result */
        $result = $this->findBy(['destination' => $destination, 'mainImage' => true]);

        return $result;
    }

    public function save(DestinationImage $image): void
    {
        $this->getEntityManager()->persist($image);
        $this->getEntityManager()->flush();
    }
}
