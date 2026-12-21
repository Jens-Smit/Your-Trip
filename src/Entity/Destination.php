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
#[ORM\UniqueConstraint(name: 'destination_geonames_idx', columns: ['geonames_id'])]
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

    #[ORM\Column(nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(nullable: true)]
    private ?int $geonamesId = null;

    #[ORM\Column(nullable: true)]
    private ?int $population = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'country_id', nullable: true, onDelete: 'SET NULL')]
    private ?Country $countryEntity = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Region $region = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?DataSource $dataSource = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastSyncedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $lastEnrichedAt = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $imageAttribution = null;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $imageLicense = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $imageFetchedAt = null;

    #[ORM\Column]
    private bool $manualOverride = false;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $wikidataId = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $website = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $commonsCategory = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $imageFileTitle = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $imageLookupAttempts = 0;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'description_data_source_id', nullable: true, onDelete: 'SET NULL')]
    private ?DataSource $descriptionDataSource = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $descriptionFetchedAt = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $likeCount = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $infoScore = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $rankScore = 0;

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

    public function setRecommendedStayDays(int $recommendedStayDays): void
    {
        $this->recommendedStayDays = $recommendedStayDays;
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

    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setCoordinates(?float $latitude, ?float $longitude): void
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getGeonamesId(): ?int
    {
        return $this->geonamesId;
    }

    public function setGeonamesId(?int $geonamesId): void
    {
        $this->geonamesId = $geonamesId;
    }

    public function getPopulation(): ?int
    {
        return $this->population;
    }

    public function setPopulation(?int $population): void
    {
        $this->population = $population;
    }

    public function getCountryEntity(): ?Country
    {
        return $this->countryEntity;
    }

    public function setCountryEntity(?Country $countryEntity): void
    {
        $this->countryEntity = $countryEntity;
    }

    public function getRegion(): ?Region
    {
        return $this->region;
    }

    public function setRegion(?Region $region): void
    {
        $this->region = $region;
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

    public function getLastEnrichedAt(): ?\DateTimeImmutable
    {
        return $this->lastEnrichedAt;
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

    public function getImageFetchedAt(): ?\DateTimeImmutable
    {
        return $this->imageFetchedAt;
    }

    public function setImageFetchedAt(\DateTimeImmutable $fetchedAt): void
    {
        $this->imageFetchedAt = $fetchedAt;
    }

    public function clearImage(): void
    {
        $this->imageUrl = null;
        $this->imageAttribution = null;
        $this->imageLicense = null;
        $this->imageFetchedAt = null;
    }

    public function setImage(string $url, string $attribution, string $license): void
    {
        $this->imageUrl = $url;
        $this->imageAttribution = $attribution;
        $this->imageLicense = $license;
        $this->imageFetchedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function setLastEnrichedAt(?\DateTimeImmutable $lastEnrichedAt): void
    {
        $this->lastEnrichedAt = $lastEnrichedAt;
    }

    public function isManualOverride(): bool
    {
        return $this->manualOverride;
    }

    public function markManualOverride(): void
    {
        $this->manualOverride = true;
    }

    /** @return Collection<int, Place> */
    public function getPlaces(): Collection
    {
        return $this->places;
    }

    public function getWikidataId(): ?string
    {
        return $this->wikidataId;
    }

    public function setWikidataId(?string $wikidataId): void
    {
        $this->wikidataId = $wikidataId;
    }

    public function getWebsite(): ?string
    {
        return $this->website;
    }

    public function setWebsite(?string $website): void
    {
        $this->website = $website;
    }

    public function getCommonsCategory(): ?string
    {
        return $this->commonsCategory;
    }

    public function setCommonsCategory(?string $commonsCategory): void
    {
        $this->commonsCategory = $commonsCategory;
    }

    public function getImageFileTitle(): ?string
    {
        return $this->imageFileTitle;
    }

    public function setImageFileTitle(?string $imageFileTitle): void
    {
        $this->imageFileTitle = $imageFileTitle;
    }

    public function getImageLookupAttempts(): int
    {
        return $this->imageLookupAttempts;
    }

    public function setImageLookupAttempts(int $attempts): void
    {
        $this->imageLookupAttempts = max(0, $attempts);
    }

    public function getDescriptionDataSource(): ?DataSource
    {
        return $this->descriptionDataSource;
    }

    public function getDescriptionFetchedAt(): ?\DateTimeImmutable
    {
        return $this->descriptionFetchedAt;
    }

    public function setDescriptionProvenance(?DataSource $source, ?\DateTimeImmutable $fetchedAt): void
    {
        $this->descriptionDataSource = $source;
        $this->descriptionFetchedAt = $fetchedAt;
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
