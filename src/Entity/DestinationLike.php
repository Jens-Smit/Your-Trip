<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DestinationLikeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Binary user like on a destination. Unique per (destination, user);
 * the denormalised likeCount on Destination is maintained transactionally
 * by the LikeService.
 */
#[ORM\Entity(repositoryClass: DestinationLikeRepository::class)]
#[ORM\UniqueConstraint(name: 'destination_like_destination_user_idx', columns: ['destination_id', 'user_id'])]
#[ORM\Index(name: 'destination_like_user_idx', columns: ['user_id'])]
class DestinationLike
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private readonly Destination $destination,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private readonly User $user,
    ) {
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): Destination
    {
        return $this->destination;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
