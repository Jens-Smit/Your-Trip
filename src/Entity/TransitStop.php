<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TransitStopRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * RI-6: read-only transit stop catalog per destination (OSM import, no
 * timetable data). Stored separately from Place so the existing search and
 * enrichment stay untouched.
 */
#[ORM\Entity(repositoryClass: TransitStopRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_transit_stop_destination_external', columns: ['destination_id', 'external_id'])]
class TransitStop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Destination $destination;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?DataSource $dataSource = null;

    #[ORM\Column(length: 64)]
    private string $externalId;

    #[ORM\Column(length: 150)]
    private string $name;

    #[ORM\Column(length: 30)]
    private string $category;

    #[ORM\Column]
    private float $latitude;

    #[ORM\Column]
    private float $longitude;

    /** Only set when the source delivered line information; never invented. */
    #[ORM\Column(length: 100, nullable: true)]
    private ?string $lines = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    public function __construct(
        Destination $destination,
        string $externalId,
        string $name,
        string $category,
        float $latitude,
        float $longitude,
    ) {
        $this->destination = $destination;
        $this->externalId = $externalId;
        $this->name = $name;
        $this->category = $category;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): Destination
    {
        return $this->destination;
    }

    public function getDataSource(): ?DataSource
    {
        return $this->dataSource;
    }

    public function setDataSource(?DataSource $dataSource): void
    {
        $this->dataSource = $dataSource;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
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

    public function setCoordinates(float $latitude, float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function getLines(): ?string
    {
        return $this->lines;
    }

    public function setLines(?string $lines): void
    {
        $this->lines = $lines;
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
