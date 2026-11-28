<?php

declare(strict_types=1);

namespace App\Entity;

use App\Affiliate\PartnerStatus;
use App\Repository\AffiliatePartnerRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AffiliatePartnerRepository::class)]
class AffiliatePartner
{
    public final const LINK_MODE_MANUAL = 'manual';
    public final const LINK_MODE_TEMPLATE = 'template';
    public final const LINK_MODE_DEEPLINK_API = 'deeplink_api';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $name;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $allowedHosts;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(length: 50, options: ['default' => 'direct'])]
    private string $network = 'direct';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $catalogKey = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $registrationUrl = null;

    #[ORM\Column(length: 20, enumType: PartnerStatus::class, options: ['default' => 'not_started'])]
    private PartnerStatus $status = PartnerStatus::NotStarted;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $statusReason = null;

    /**
     * Non-secret configuration values (e.g. marker, project id). Never store
     * secrets here.
     *
     * @var array<string, string>
     */
    #[ORM\Column(type: Types::JSON, options: ['default' => '{}'])]
    private array $settings = [];

    /**
     * Encrypted credential blob managed by the credential vault. Never access
     * this value directly; use App\Affiliate\Security\CredentialVault.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $secrets = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $credentialsConfigured = false;

    #[ORM\Column(length: 20, options: ['default' => self::LINK_MODE_MANUAL])]
    private string $linkMode = self::LINK_MODE_MANUAL;

    /**
     * Hosts of verified, generated affiliate URLs (network redirect hosts).
     *
     * @var list<string>
     */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    private array $verifiedHosts = [];

    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $testAffiliateUrl = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $testGeneratedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $testConfirmedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $approvedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $activatedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastCheckedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $lastError = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @param list<string> $allowedHosts */
    public function __construct(string $name, array $allowedHosts)
    {
        $this->name = $name;
        $this->allowedHosts = $allowedHosts;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    /** @return list<string> */
    public function getAllowedHosts(): array
    {
        return $this->allowedHosts;
    }

    /** @param list<string> $allowedHosts */
    public function setAllowedHosts(array $allowedHosts): void
    {
        $this->allowedHosts = $allowedHosts;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function allowsHost(string $host): bool
    {
        $normalized = self::normalizeHost($host);

        return in_array($normalized, array_map(self::normalizeHost(...), $this->allowedHosts), true);
    }

    public function allowsVerifiedHost(string $host): bool
    {
        $normalized = self::normalizeHost($host);

        return in_array($normalized, array_map(self::normalizeHost(...), $this->verifiedHosts), true);
    }

    public function addVerifiedHost(string $host): void
    {
        $normalized = self::normalizeHost($host);

        if ($normalized !== '' && !in_array($normalized, $this->verifiedHosts, true)) {
            $this->verifiedHosts[] = $normalized;
        }
    }

    public function getNetwork(): string
    {
        return $this->network;
    }

    public function setNetwork(string $network): void
    {
        $this->network = $network;
    }

    public function getCatalogKey(): ?string
    {
        return $this->catalogKey;
    }

    public function setCatalogKey(?string $catalogKey): void
    {
        $this->catalogKey = $catalogKey;
    }

    public function getRegistrationUrl(): ?string
    {
        return $this->registrationUrl;
    }

    public function setRegistrationUrl(?string $registrationUrl): void
    {
        $this->registrationUrl = $registrationUrl;
    }

    public function getStatus(): PartnerStatus
    {
        return $this->status;
    }

    public function setStatus(PartnerStatus $status): void
    {
        $this->status = $status;
    }

    public function getStatusReason(): ?string
    {
        return $this->statusReason;
    }

    public function setStatusReason(?string $statusReason): void
    {
        $this->statusReason = $statusReason;
    }

    /** @return array<string, string> */
    public function getSettings(): array
    {
        return $this->settings;
    }

    /** @param array<string, string> $settings */
    public function setSettings(array $settings): void
    {
        $this->settings = $settings;
    }

    public function getSecrets(): ?string
    {
        return $this->secrets;
    }

    public function setSecrets(?string $secrets): void
    {
        $this->secrets = $secrets;
    }

    public function isCredentialsConfigured(): bool
    {
        return $this->credentialsConfigured;
    }

    public function setCredentialsConfigured(bool $credentialsConfigured): void
    {
        $this->credentialsConfigured = $credentialsConfigured;
    }

    public function getLinkMode(): string
    {
        return $this->linkMode;
    }

    public function setLinkMode(string $linkMode): void
    {
        $this->linkMode = $linkMode;
    }

    public function getTestAffiliateUrl(): ?string
    {
        return $this->testAffiliateUrl;
    }

    public function setTestAffiliateUrl(?string $testAffiliateUrl): void
    {
        $this->testAffiliateUrl = $testAffiliateUrl;
    }

    public function getTestGeneratedAt(): ?\DateTimeImmutable
    {
        return $this->testGeneratedAt;
    }

    public function setTestGeneratedAt(?\DateTimeImmutable $testGeneratedAt): void
    {
        $this->testGeneratedAt = $testGeneratedAt;
    }

    public function getTestConfirmedAt(): ?\DateTimeImmutable
    {
        return $this->testConfirmedAt;
    }

    public function setTestConfirmedAt(?\DateTimeImmutable $testConfirmedAt): void
    {
        $this->testConfirmedAt = $testConfirmedAt;
    }

    public function getApprovedAt(): ?\DateTimeImmutable
    {
        return $this->approvedAt;
    }

    public function setApprovedAt(?\DateTimeImmutable $approvedAt): void
    {
        $this->approvedAt = $approvedAt;
    }

    public function getActivatedAt(): ?\DateTimeImmutable
    {
        return $this->activatedAt;
    }

    public function setActivatedAt(?\DateTimeImmutable $activatedAt): void
    {
        $this->activatedAt = $activatedAt;
    }

    public function getLastCheckedAt(): ?\DateTimeImmutable
    {
        return $this->lastCheckedAt;
    }

    public function setLastCheckedAt(?\DateTimeImmutable $lastCheckedAt): void
    {
        $this->lastCheckedAt = $lastCheckedAt;
    }

    public function getLastSyncedAt(): ?\DateTimeImmutable
    {
        return $this->lastSyncedAt;
    }

    public function setLastSyncedAt(?\DateTimeImmutable $lastSyncedAt): void
    {
        $this->lastSyncedAt = $lastSyncedAt;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function setLastError(?string $lastError): void
    {
        $this->lastError = $lastError;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * A partner may only be advertised when it is operational (approved
     * lifecycle) and not paused.
     */
    public function isOperational(): bool
    {
        return $this->active && $this->status->isOperational();
    }

    public static function normalizeHost(string $host): string
    {
        $host = mb_strtolower(trim($host));

        if ($host === '') {
            return '';
        }

        if (!function_exists('idn_to_ascii')) {
            return preg_match('/[\x80-\xff]/', $host) === 1 ? '' : $host;
        }

        $ascii = idn_to_ascii($host, \IDNA_NONTRANSITIONAL_TO_ASCII, \INTL_IDNA_VARIANT_UTS46);

        return is_string($ascii) && $ascii !== '' ? mb_strtolower($ascii) : '';
    }
}
