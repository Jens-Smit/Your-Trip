<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SubscriptionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * PB-2: Premium-Abo eines Nutzers gegen Mollie. Ein Nutzer hat maximal
 * eine Subscription (Unique-Constraint); canceled behaelt Premium bis
 * zum Ende der Restlaufzeit (nextBillingDate).
 */
#[ORM\Entity(repositoryClass: SubscriptionRepository::class)]
#[ORM\Table(name: 'subscription')]
#[ORM\UniqueConstraint(name: 'subscription_user_unique', columns: ['user_id'])]
class Subscription
{
    public const string STATUS_PENDING = 'pending';
    public const string STATUS_ACTIVE = 'active';
    public const string STATUS_CANCELED = 'canceled';
    public const string STATUS_PAST_DUE = 'past_due';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Plan $plan;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $mollieCustomerId = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $mollieMandateId = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $mollieSubscriptionId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $currentPeriodStart = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $nextBillingDate = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, Plan $plan)
    {
        $this->user = $user;
        $this->plan = $plan;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getPlan(): Plan
    {
        return $this->plan;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function markActive(): void
    {
        $this->status = self::STATUS_ACTIVE;
    }

    public function markCanceled(\DateTimeImmutable $cancelledAt): void
    {
        $this->status = self::STATUS_CANCELED;
        $this->cancelledAt = $cancelledAt;
    }

    public function markPastDue(): void
    {
        $this->status = self::STATUS_PAST_DUE;
    }

    public function getMollieCustomerId(): ?string
    {
        return $this->mollieCustomerId;
    }

    public function setMollieCustomerId(?string $mollieCustomerId): void
    {
        $this->mollieCustomerId = $mollieCustomerId;
    }

    public function getMollieMandateId(): ?string
    {
        return $this->mollieMandateId;
    }

    public function setMollieMandateId(?string $mollieMandateId): void
    {
        $this->mollieMandateId = $mollieMandateId;
    }

    public function getMollieSubscriptionId(): ?string
    {
        return $this->mollieSubscriptionId;
    }

    public function setMollieSubscriptionId(?string $mollieSubscriptionId): void
    {
        $this->mollieSubscriptionId = $mollieSubscriptionId;
    }

    public function getCurrentPeriodStart(): ?\DateTimeImmutable
    {
        return $this->currentPeriodStart;
    }

    public function setCurrentPeriodStart(\DateTimeImmutable $currentPeriodStart): void
    {
        $this->currentPeriodStart = $currentPeriodStart;
    }

    public function getNextBillingDate(): ?\DateTimeImmutable
    {
        return $this->nextBillingDate;
    }

    public function setNextBillingDate(\DateTimeImmutable $nextBillingDate): void
    {
        $this->nextBillingDate = $nextBillingDate;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
