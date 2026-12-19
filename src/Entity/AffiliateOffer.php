<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AffiliateOfferRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AffiliateOfferRepository::class)]
class AffiliateOffer
{
    public final const CATEGORY_ACCOMMODATION = 'accommodation';
    public final const CATEGORY_FLIGHT = 'flight';
    public final const CATEGORY_RAIL = 'rail';
    public final const CATEGORY_CAR_RENTAL = 'car_rental';
    public final const CATEGORY_TRANSFER = 'transfer';
    public final const CATEGORY_TOUR = 'tour';
    public final const CATEGORY_INSURANCE = 'insurance';
    public final const CATEGORY_OTHER = 'other';

    /** RI-10: Kontext fuer Angebote mit Start-/Ziel-/Datum-Bezug (z. B. Tickets). */
    public final const CONTEXT_TRANSPORT = 'transport';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private AffiliatePartner $partner;

    #[ORM\Column(length: 150)]
    private string $title;

    #[ORM\Column(length: 50)]
    private string $category;

    /**
     * Canonical target URL of the partner page. The generated affiliate URL
     * is stored separately in $affiliateUrl.
     */
    #[ORM\Column(length: 500)]
    private string $targetUrl;

    #[ORM\Column]
    private bool $active = true;

    #[ORM\Column(length: 1000, nullable: true)]
    private ?string $affiliateUrl = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $linkType = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $builderVersion = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $subId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $linkVerifiedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Destination $destination = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Place $place = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Accommodation $accommodation = null;

    #[ORM\Column(length: 5, nullable: true)]
    private ?string $market = null;

    /** @var list<string>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $tags = null;

    /**
     * AP-8: optional travel season or period this offer applies to,
     * e.g. "2026-07 bis 2026-09" or "Sommer".
     */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $travelSeason = null;

    /** RI-10: Kontext des Angebots (z. B. transport); Deep-Link-Parameter bleiben Betreiber-Verifikation (RI-H-2). */
    #[ORM\Column(length: 30, nullable: true)]
    private ?string $context = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $originName = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $destinationName = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $contextDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(AffiliatePartner $partner, string $title, string $category, string $targetUrl)
    {
        $this->partner = $partner;
        $this->title = $title;
        $this->category = $category;
        $this->targetUrl = $targetUrl;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPartner(): AffiliatePartner
    {
        return $this->partner;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function getTargetUrl(): string
    {
        return $this->targetUrl;
    }

    public function setTargetUrl(string $targetUrl): void
    {
        $this->targetUrl = $targetUrl;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): void
    {
        $this->active = $active;
    }

    public function getAffiliateUrl(): ?string
    {
        return $this->affiliateUrl;
    }

    public function setAffiliateUrl(?string $affiliateUrl): void
    {
        $this->affiliateUrl = $affiliateUrl;
    }

    public function getLinkType(): ?string
    {
        return $this->linkType;
    }

    public function setLinkType(?string $linkType): void
    {
        $this->linkType = $linkType;
    }

    public function getBuilderVersion(): ?string
    {
        return $this->builderVersion;
    }

    public function setBuilderVersion(?string $builderVersion): void
    {
        $this->builderVersion = $builderVersion;
    }

    public function getSubId(): ?string
    {
        return $this->subId;
    }

    public function setSubId(?string $subId): void
    {
        $this->subId = $subId;
    }

    public function getLinkVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->linkVerifiedAt;
    }

    public function setLinkVerifiedAt(?\DateTimeImmutable $linkVerifiedAt): void
    {
        $this->linkVerifiedAt = $linkVerifiedAt;
    }

    public function getDestination(): ?Destination
    {
        return $this->destination;
    }

    public function setDestination(?Destination $destination): void
    {
        $this->destination = $destination;
    }

    public function getPlace(): ?Place
    {
        return $this->place;
    }

    public function setPlace(?Place $place): void
    {
        $this->place = $place;
    }

    public function getAccommodation(): ?Accommodation
    {
        return $this->accommodation;
    }

    public function setAccommodation(?Accommodation $accommodation): void
    {
        $this->accommodation = $accommodation;
    }

    public function getMarket(): ?string
    {
        return $this->market;
    }

    public function setMarket(?string $market): void
    {
        $this->market = $market;
    }

    /** @return list<string>|null */
    public function getTags(): ?array
    {
        return $this->tags;
    }

    /** @param list<string>|null $tags */
    public function setTags(?array $tags): void
    {
        $this->tags = $tags;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): void
    {
        $this->expiresAt = $expiresAt;
    }

    public function getContext(): ?string
    {
        return $this->context;
    }

    public function setContext(?string $context): void
    {
        $this->context = $context;
    }

    public function getOriginName(): ?string
    {
        return $this->originName;
    }

    public function setOriginName(?string $originName): void
    {
        $this->originName = $originName;
    }

    public function getDestinationName(): ?string
    {
        return $this->destinationName;
    }

    public function setDestinationName(?string $destinationName): void
    {
        $this->destinationName = $destinationName;
    }

    public function getContextDate(): ?\DateTimeImmutable
    {
        return $this->contextDate;
    }

    public function setContextDate(?\DateTimeImmutable $contextDate): void
    {
        $this->contextDate = $contextDate;
    }

    public function getTravelSeason(): ?string
    {
        return $this->travelSeason;
    }

    public function setTravelSeason(?string $travelSeason): void
    {
        $this->travelSeason = $travelSeason;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $this->expiresAt !== null && $this->expiresAt < $now;
    }
}
