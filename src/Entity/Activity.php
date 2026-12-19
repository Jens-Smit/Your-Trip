<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ActivityRepository;
use App\Tourism\ActivityCategories;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Automatically or manually maintained tourist activity or excursion
 * target assigned to a destination.
 */
#[ORM\Entity(repositoryClass: ActivityRepository::class)]
class Activity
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
}
