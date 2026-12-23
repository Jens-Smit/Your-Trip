<?php

declare(strict_types=1);

namespace App\Entity;

use App\Media\Contract\EditorialImageHolder;
use App\Repository\PlaceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlaceRepository::class)]
#[ORM\UniqueConstraint(name: 'place_slug_idx', columns: ['slug'])]
class Place implements EditorialImageHolder
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $slug;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 50)]
    private string $category;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    #[ORM\Column]
    private float $latitude;

    #[ORM\Column]
    private float $longitude;

    #[ORM\Column(nullable: true)]
    private ?int $visitDurationMinutes = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $priceLevel = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $openingHours = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $wikidataId = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $imageAttribution = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $imageLicense = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $cuisine = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $descriptionSourceKey = null;

    #[ORM\Column]
    private bool $published = true;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $externalId = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'data_source_id', nullable: true, onDelete: 'SET NULL')]
    private ?DataSource $dataSource = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    #[ORM\Column]
    private bool $manualOverride = false;

    #[ORM\ManyToOne(inversedBy: 'places')]
    #[ORM\JoinColumn(nullable: false)]
    private Destination $destination;

    public function __construct(Destination $destination, string $slug, string $name, string $category, string $description, float $latitude, float $longitude)
    {
        $this->destination = $destination;
        $this->slug = $slug;
        $this->name = $name;
        $this->category = $category;
        $this->description = $description;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function getVisitDurationMinutes(): ?int
    {
        return $this->visitDurationMinutes;
    }

    public function setVisitDurationMinutes(?int $minutes): void
    {
        $this->visitDurationMinutes = $minutes;
    }

    public function getPriceLevel(): ?string
    {
        return $this->priceLevel;
    }

    public function setPriceLevel(?string $priceLevel): void
    {
        $this->priceLevel = $priceLevel;
    }

    public function getOpeningHours(): ?string
    {
        return $this->openingHours;
    }

    public function setOpeningHours(?string $openingHours): void
    {
        $this->openingHours = $openingHours;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): void
    {
        $this->website = $website;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): void
    {
        $this->phone = $phone;
    }

    public function getWikidataId(): ?string
    {
        return $this->wikidataId;
    }

    public function setWikidataId(?string $wikidataId): void
    {
        $this->wikidataId = $wikidataId;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function getImageAttribution(): ?string
    {
        return $this->imageAttribution;
    }

    public function getImageLicense(): ?string
    {
        return $this->imageLicense;
    }

    public function setImage(string $url, string $attribution, string $license): void
    {
        $this->imageUrl = $url;
        $this->imageAttribution = $attribution;
        $this->imageLicense = $license;
    }

    public function clearImage(): void
    {
        $this->imageUrl = null;
        $this->imageAttribution = null;
        $this->imageLicense = null;
    }

    public function getCuisine(): ?string
    {
        return $this->cuisine;
    }

    public function setCuisine(?string $cuisine): void
    {
        $this->cuisine = $cuisine;
    }

    public function setPublished(bool $published): void
    {
        $this->published = $published;
    }

    public function setManualOverride(bool $manualOverride): void
    {
        $this->manualOverride = $manualOverride;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function setExternalId(?string $externalId): void
    {
        $this->externalId = $externalId;
    }

    public function getDataSource(): ?DataSource
    {
        return $this->dataSource;
    }

    public function setDataSource(?DataSource $dataSource): void
    {
        $this->dataSource = $dataSource;
    }

    public function getLastSyncedAt(): ?\DateTimeImmutable
    {
        return $this->lastSyncedAt;
    }

    public function setLastSyncedAt(?\DateTimeImmutable $lastSyncedAt): void
    {
        $this->lastSyncedAt = $lastSyncedAt;
    }

    public function isManualOverride(): bool
    {
        return $this->manualOverride;
    }

    public function markManualOverride(): void
    {
        $this->manualOverride = true;
    }

    public function getDestination(): Destination
    {
        return $this->destination;
    }

    public function setDestination(Destination $destination): void
    {
        $this->destination = $destination;
    }

    public function getDescriptionSourceKey(): ?string
    {
        return $this->descriptionSourceKey;
    }

    public function setDescriptionSourceKey(?string $sourceKey): void
    {
        $this->descriptionSourceKey = $sourceKey;
    }
}
