<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ActivityLikeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Binary user like on an activity (no star ratings by design). Unique per
 * (activity, user); the denormalised likeCount on Activity is maintained
 * transactionally by the LikeService.
 */
#[ORM\Entity(repositoryClass: ActivityLikeRepository::class)]
#[ORM\UniqueConstraint(name: 'activity_like_activity_user_idx', columns: ['activity_id', 'user_id'])]
#[ORM\Index(name: 'activity_like_user_idx', columns: ['user_id'])]
class ActivityLike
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
        private readonly Activity $activity,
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

    public function getActivity(): Activity
    {
        return $this->activity;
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
