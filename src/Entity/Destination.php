<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\DestinationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DestinationRepository::class)]
#[ORM\UniqueConstraint(name: 'destination_slug_idx', columns: ['slug'])]
class Destination
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $slug;

    #[ORM\Column(length: 120)]
    private string $name;

    #[ORM\Column(length: 80)]
    private string $country;

    #[ORM\Column(length: 200)]
    private string $tagline;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    #[ORM\Column(length: 120)]
    private string $bestSeason;

    #[ORM\Column]
    private int $recommendedStayDays;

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

    /** @var Collection<int, Place> */
    #[ORM\OneToMany(mappedBy: 'destination', targetEntity: Place::class, orphanRemoval: true)]
    private Collection $places;

    public function __construct(string $slug, string $name, string $country, string $tagline, string $description, string $bestSeason, int $recommendedStayDays)
    {
        $this->slug = $slug;
        $this->name = $name;
        $this->country = $country;
        $this->tagline = $tagline;
        $this->description = $description;
        $this->bestSeason = $bestSeason;
        $this->recommendedStayDays = $recommendedStayDays;
        $this->places = new ArrayCollection();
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

    public function getCountry(): string
    {
        return $this->country;
    }

    public function getTagline(): string
    {
        return $this->tagline;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getBestSeason(): string
    {
        return $this->bestSeason;
    }

    public function getRecommendedStayDays(): int
    {
        return $this->recommendedStayDays;
    }

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function setCountry(string $country): void
    {
        $this->country = $country;
    }

    public function setTagline(string $tagline): void
    {
        $this->tagline = $tagline;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function setBestSeason(string $bestSeason): void
    {
        $this->bestSeason = $bestSeason;
    }

    public function setRecommendedStayDays(int $days): void
    {
        $this->recommendedStayDays = max(1, $days);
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

    /** @return Collection<int, Place> */
    public function getPlaces(): Collection
    {
        return $this->places;
    }
}
