<?php

declare(strict_types=1);

namespace App\Entity;

use App\Media\Contract\EditorialImageHolder;
use App\Repository\ActivityRepository;
use App\Tourism\ActivityCategories;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Automatically or manually maintained tourist activity or excursion
 * target assigned to a destination.
 */
#[ORM\Entity(repositoryClass: ActivityRepository::class)]
class Activity implements EditorialImageHolder
{
    public final const CATEGORY_TOUR = ActivityCategories::TOUR;
    public final const CATEGORY_THEME_PARK = ActivityCategories::THEME_PARK;
    public final const CATEGORY_WATER_SPORTS = ActivityCategories::WATER_SPORTS;
    public final const CATEGORY_HIKING = ActivityCategories::HIKING;
    public final const CATEGORY_SPORTS = ActivityCategories::SPORTS;
    public final const CATEGORY_OTHER = ActivityCategories::OTHER;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Destination $destination;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $externalId = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?DataSource $dataSource = null;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 30)]
    private string $category;

    #[ORM\Column]
    private float $latitude;

    #[ORM\Column]
    private float $longitude;

    #[ORM\Column]
    private bool $manualOverride = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $openingHours = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $wikidataId = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $imageAttribution = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $imageLicense = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $descriptionSourceKey = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $likeCount = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $infoScore = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $rankScore = 0;

    #[ORM\Column]
    private bool $published = true;

    public function __construct(
        Destination $destination,
        string $name,
        string $category,
        float $latitude,
        float $longitude,
        ?string $externalId = null,
    ) {
        $this->destination = $destination;
        $this->name = $name;
        $this->category = $category;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->externalId = $externalId;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): Destination
    {
        return $this->destination;
    }

    public function setDestination(Destination $destination): void
    {
        $this->destination = $destination;
    }

    public function getExternalId(): ?string
    {
        return $this->externalId;
    }

    public function getDataSource(): ?DataSource
    {
        return $this->dataSource;
    }

    public function setDataSource(?DataSource $dataSource): void
    {
        $this->dataSource = $dataSource;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setCoordinates(float $latitude, float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function setPublished(bool $published): void
    {
        $this->published = $published;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function isManualOverride(): bool
    {
        return $this->manualOverride;
    }

    public function markManualOverride(): void
    {
        $this->manualOverride = true;
    }

    public function getLastSyncedAt(): ?\DateTimeImmutable
    {
        return $this->lastSyncedAt;
    }

    public function setLastSyncedAt(?\DateTimeImmutable $lastSyncedAt): void
    {
        $this->lastSyncedAt = $lastSyncedAt;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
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

    public function getDescriptionSourceKey(): ?string
    {
        return $this->descriptionSourceKey;
    }

    public function setDescriptionSourceKey(?string $sourceKey): void
    {
        $this->descriptionSourceKey = $sourceKey;
    }

    public function getLikeCount(): int
    {
        return $this->likeCount;
    }

    public function setLikeCount(int $likeCount): void
    {
        $this->likeCount = max(0, $likeCount);
    }

    public function incrementLikeCount(): void
    {
        ++$this->likeCount;
    }

    public function decrementLikeCount(): void
    {
        $this->likeCount = max(0, $this->likeCount - 1);
    }

    public function getInfoScore(): int
    {
        return $this->infoScore;
    }

    public function setInfoScore(int $infoScore): void
    {
        $this->infoScore = max(0, min(100, $infoScore));
    }

    public function getRankScore(): int
    {
        return $this->rankScore;
    }

    public function setRankScore(int $rankScore): void
    {
        $this->rankScore = $rankScore;
    }
}
