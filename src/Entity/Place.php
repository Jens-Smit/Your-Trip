<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\PlaceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlaceRepository::class)]
#[ORM\UniqueConstraint(name: 'place_slug_idx', columns: ['slug'])]
class Place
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

    #[ORM\Column]
    private bool $published = true;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $sourceName = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $sourceUrl = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $license = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastImportedAt = null;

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

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setCoordinates(float $latitude, float $longitude): void
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            throw new \InvalidArgumentException('Koordinaten sind ungueltig.');
        }

        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function setPublished(bool $published): void
    {
        $this->published = $published;
    }

    public function getSourceName(): ?string
    {
        return $this->sourceName;
    }

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function getLicense(): ?string
    {
        return $this->license;
    }

    public function getLastImportedAt(): ?\DateTimeImmutable
    {
        return $this->lastImportedAt;
    }

    public function setProvenance(?string $sourceName, ?string $sourceUrl, ?string $license, ?\DateTimeImmutable $lastImportedAt = null): void
    {
        $this->sourceName = $sourceName !== null ? mb_substr($sourceName, 0, 120) : null;
        $this->sourceUrl = $sourceUrl !== null ? mb_substr($sourceUrl, 0, 500) : null;
        $this->license = $license !== null ? mb_substr($license, 0, 200) : null;
        $this->lastImportedAt = $lastImportedAt;
    }

    public function setPriceLevel(?string $priceLevel): void
    {
        $this->priceLevel = $priceLevel;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function getDestination(): Destination
    {
        return $this->destination;
    }
}
