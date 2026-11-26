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
final class Destination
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

    /** @return Collection<int, Place> */
    public function getPlaces(): Collection
    {
        return $this->places;
    }
}
