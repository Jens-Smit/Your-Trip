<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AccommodationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Automatically or manually maintained accommodation (hotel, hostel, ...)
 * assigned to a destination. Records keep their external identifier and
 * source so repeated imports update instead of duplicate.
 */
#[ORM\Entity(repositoryClass: AccommodationRepository::class)]
class Accommodation
{
    public final const TYPE_HOTEL = 'hotel';
    public final const TYPE_HOSTEL = 'hostel';
    public final const TYPE_GUEST_HOUSE = 'guest_house';
    public final const TYPE_APARTMENT = 'apartment';
    public final const TYPE_MOTEL = 'motel';
    public final const TYPE_CAMPING = 'camping';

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
    private string $type;

    #[ORM\Column]
    private float $latitude;

    #[ORM\Column]
    private float $longitude;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $address = null;

    #[ORM\Column]
    private bool $manualOverride = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    public function __construct(
        Destination $destination,
        string $name,
        string $type,
        float $latitude,
        float $longitude,
        ?string $externalId = null,
    ) {
        $this->destination = $destination;
        $this->name = $name;
        $this->type = $type;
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

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): void
    {
        $this->type = $type;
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

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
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
