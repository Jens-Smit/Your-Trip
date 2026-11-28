<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AffiliateAuditLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Audit trail of status and configuration changes in the affiliate system.
 * Details must never contain credentials or secrets.
 */
#[ORM\Entity(repositoryClass: AffiliateAuditLogRepository::class)]
#[ORM\Index(name: 'idx_affiliate_audit_log_created_at', columns: ['created_at'])]
class AffiliateAuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?AffiliatePartner $partner = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?AffiliateOffer $offer = null;

    #[ORM\Column(length: 50)]
    private string $action;

    /**
     * JSON details without secrets, e.g. {"from": "configured", "to": "testing"}.
     *
     * @var array<string, mixed>
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $detail = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $actorEmail = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed>|null $detail
     */
    public function __construct(string $action, ?AffiliatePartner $partner = null, ?AffiliateOffer $offer = null, ?array $detail = null, ?string $actorEmail = null)
    {
        $this->action = $action;
        $this->partner = $partner;
        $this->offer = $offer;
        $this->detail = $detail;
        $this->actorEmail = $actorEmail;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPartner(): ?AffiliatePartner
    {
        return $this->partner;
    }

    public function getOffer(): ?AffiliateOffer
    {
        return $this->offer;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    /** @return array<string, mixed>|null */
    public function getDetail(): ?array
    {
        return $this->detail;
    }

    public function getActorEmail(): ?string
    {
        return $this->actorEmail;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
