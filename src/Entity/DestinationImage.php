<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DestinationImageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A freely licensed image of a destination (galerie model): several images
 * per destination are possible without schema break; the main image is
 * additionally mirrored onto destination.imageUrl for the existing templates.
 * License and attribution are persisted per image.
 */
#[ORM\Entity(repositoryClass: DestinationImageRepository::class)]
#[ORM\UniqueConstraint(name: 'destination_image_url_idx', columns: ['destination_id', 'url'])]
class DestinationImage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Destination $destination;

    #[ORM\Column(length: 512)]
    private string $url;

    #[ORM\Column(type: Types::TEXT)]
    private string $attribution;

    #[ORM\Column(length: 64)]
    private string $license;

    #[ORM\Column(length: 50)]
    private string $sourceKey;

    #[ORM\Column]
    private bool $mainImage;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $fetchedAt = null;

    public function __construct(
        Destination $destination,
        string $url,
        string $attribution,
        string $license,
        string $sourceKey,
        bool $mainImage = false,
    ) {
        $this->destination = $destination;
        $this->url = $url;
        $this->attribution = $attribution;
        $this->license = $license;
        $this->sourceKey = $sourceKey;
        $this->mainImage = $mainImage;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDestination(): Destination
    {
        return $this->destination;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getAttribution(): string
    {
        return $this->attribution;
    }

    public function getLicense(): string
    {
        return $this->license;
    }

    public function getSourceKey(): string
    {
        return $this->sourceKey;
    }

    public function isMainImage(): bool
    {
        return $this->mainImage;
    }

    public function demoteFromMain(): void
    {
        $this->mainImage = false;
    }

    public function markFetched(\DateTimeImmutable $fetchedAt): void
    {
        $this->fetchedAt = $fetchedAt;
    }

    public function getFetchedAt(): ?\DateTimeImmutable
    {
        return $this->fetchedAt;
    }
}
