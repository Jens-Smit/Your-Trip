<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ActivityCommentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * User comment on an activity. Fresh comments are pending and become
 * visible only after AI moderation (or an admin override); the moderation
 * verdict feeds the ranking penalty of the activity.
 */
#[ORM\Entity(repositoryClass: ActivityCommentRepository::class)]
#[ORM\Index(name: 'activity_comment_activity_status_idx', columns: ['activity_id', 'status'])]
#[ORM\Index(name: 'activity_comment_status_created_idx', columns: ['status', 'created_at'])]
class ActivityComment
{
    public const string STATUS_PENDING = 'pending';
    public const string STATUS_APPROVED = 'approved';
    public const string STATUS_REJECTED = 'rejected';

    public const string REASON_HATE = 'hate';
    public const string REASON_LOW_VALUE = 'low_value';
    public const string REASON_PERSONAL_DATA = 'personal_data';
    public const string REASON_OFF_TOPIC = 'off_topic';

    public const int REPORT_QUEUE_THRESHOLD = 3;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private int $reportedCount = 0;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $moderationReason = null;

    #[ORM\Column(nullable: true)]
    private ?float $moderationScore = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $moderatedAt = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private readonly Activity $activity,
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private readonly User $user,
        #[ORM\Column(type: Types::TEXT, length: 1000)]
        private string $text,
        #[ORM\Column(length: 20, options: ['default' => self::STATUS_PENDING])]
        private string $status = self::STATUS_PENDING,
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

    public function getText(): string
    {
        return $this->text;
    }

    public function setText(string $text): void
    {
        $this->text = $text;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function approve(): void
    {
        $this->status = self::STATUS_APPROVED;
        $this->moderationReason = null;
        $this->moderatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function reject(string $reason): void
    {
        $this->status = self::STATUS_REJECTED;
        $this->moderationReason = $reason;
        $this->moderatedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getModerationReason(): ?string
    {
        return $this->moderationReason;
    }

    public function setModerationScore(?float $score): void
    {
        $this->moderationScore = $score;
    }

    public function getModerationScore(): ?float
    {
        return $this->moderationScore;
    }

    public function getModeratedAt(): ?\DateTimeImmutable
    {
        return $this->moderatedAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getReportedCount(): int
    {
        return $this->reportedCount;
    }

    public function incrementReportedCount(): void
    {
        ++$this->reportedCount;
    }

    public function isReported(): bool
    {
        return $this->reportedCount >= self::REPORT_QUEUE_THRESHOLD;
    }
}
