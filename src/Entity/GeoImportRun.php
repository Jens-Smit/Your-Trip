<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\GeoImportRunRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Audit record for one asynchronous import or enrichment run. Every automated
 * import writes exactly one run entry so that operators can trace status,
 * counts, errors and retrigger failed runs.
 */
#[ORM\Entity(repositoryClass: GeoImportRunRepository::class)]
class GeoImportRun
{
    public final const SCOPE_CONTINENT = 'continent';
    public final const SCOPE_COUNTRY = 'country';
    public final const SCOPE_ENRICH = 'enrich';

    public final const STATUS_RUNNING = 'running';
    public final const STATUS_COMPLETED = 'completed';
    public final const STATUS_FAILED = 'failed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    private string $scope;

    #[ORM\Column(length: 50)]
    private string $sourceKey;

    #[ORM\Column(length: 100)]
    private string $subject;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_RUNNING;

    #[ORM\Column]
    private int $countries = 0;

    #[ORM\Column]
    private int $regions = 0;

    #[ORM\Column]
    private int $cities = 0;

    #[ORM\Column]
    private int $places = 0;

    #[ORM\Column]
    private int $accommodations = 0;

    #[ORM\Column]
    private int $activities = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $error = null;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $detail = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    public function __construct(string $scope, string $sourceKey, string $subject)
    {
        $this->scope = $scope;
        $this->sourceKey = $sourceKey;
        $this->subject = $subject;
        $this->startedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function getSourceKey(): string
    {
        return $this->sourceKey;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function markCompleted(): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->finishedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function markFailed(string $error): void
    {
        $this->status = self::STATUS_FAILED;
        $this->error = mb_substr($error, 0, 2000);
        $this->finishedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function incrementCountries(): void
    {
        ++$this->countries;
    }

    public function incrementRegions(): void
    {
        ++$this->regions;
    }

    public function incrementCities(): void
    {
        ++$this->cities;
    }

    public function incrementPlaces(): void
    {
        ++$this->places;
    }

    public function incrementAccommodations(): void
    {
        ++$this->accommodations;
    }

    public function incrementActivities(): void
    {
        ++$this->activities;
    }

    public function getCountries(): int
    {
        return $this->countries;
    }

    public function getRegions(): int
    {
        return $this->regions;
    }

    public function getCities(): int
    {
        return $this->cities;
    }

    public function getPlaces(): int
    {
        return $this->places;
    }

    public function getAccommodations(): int
    {
        return $this->accommodations;
    }

    public function getActivities(): int
    {
        return $this->activities;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    /** @return array<string, mixed>|null */
    public function getDetail(): ?array
    {
        return $this->detail;
    }

    /** @param array<string, mixed>|null $detail */
    public function setDetail(?array $detail): void
    {
        $this->detail = $detail;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }
}
