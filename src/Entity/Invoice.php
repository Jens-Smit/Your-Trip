<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InvoiceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * PB-2: fortlaufender Premium-Beleg. paymentId ist eindeutig und stellt
 * die Idempotenz bei mehrfacher Webhook-Zustellung sicher: genau eine
 * Aktivierung, genau ein Beleg je Zahlung.
 */
#[ORM\Entity(repositoryClass: InvoiceRepository::class)]
#[ORM\Table(name: 'invoice')]
#[ORM\UniqueConstraint(name: 'invoice_number_unique', columns: ['number'])]
#[ORM\UniqueConstraint(name: 'invoice_payment_id_unique', columns: ['payment_id'])]
class Invoice
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Subscription $subscription;

    #[ORM\Column(length: 30)]
    private string $number;

    #[ORM\Column]
    private int $amountCents;

    #[ORM\Column(length: 40)]
    private string $paymentId;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $issuedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $periodStart;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $periodEnd;

    public function __construct(
        Subscription $subscription,
        string $number,
        int $amountCents,
        string $paymentId,
        \DateTimeImmutable $issuedAt,
        \DateTimeImmutable $periodStart,
        \DateTimeImmutable $periodEnd,
    ) {
        $this->subscription = $subscription;
        $this->number = $number;
        $this->amountCents = $amountCents;
        $this->paymentId = $paymentId;
        $this->issuedAt = $issuedAt;
        $this->periodStart = $periodStart;
        $this->periodEnd = $periodEnd;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSubscription(): Subscription
    {
        return $this->subscription;
    }

    public function getNumber(): string
    {
        return $this->number;
    }

    public function getAmountCents(): int
    {
        return $this->amountCents;
    }

    public function getPaymentId(): string
    {
        return $this->paymentId;
    }

    public function getIssuedAt(): \DateTimeImmutable
    {
        return $this->issuedAt;
    }

    public function getPeriodStart(): \DateTimeImmutable
    {
        return $this->periodStart;
    }

    public function getPeriodEnd(): \DateTimeImmutable
    {
        return $this->periodEnd;
    }
}
