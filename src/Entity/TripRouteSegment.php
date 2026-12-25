<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TripRouteSegmentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * RI-7: real route segment between two consecutive plan elements of a day
 * (or from a plan element to its nearest transit stop). Distance, duration
 * and geometry come from the routing gateway; source "fallback_air" marks a
 * transparent straight-line estimate when no routing data is available.
 */
#[ORM\Entity(repositoryClass: TripRouteSegmentRepository::class)]
class TripRouteSegment
{
    public const string SOURCE_ORS = 'ors';
    public const string SOURCE_FALLBACK_AIR = 'fallback_air';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'routeSegments')]
    #[ORM\JoinColumn(name: 'trip_day_id', nullable: false, onDelete: 'CASCADE')]
    private TripDay $day;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?TripActivity $fromActivity = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?TripActivity $toActivity = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?TransitStop $transitStop = null;

    #[ORM\Column(length: 30)]
    private string $profile;

    #[ORM\Column]
    private int $distanceMeters;

    #[ORM\Column]
    private int $durationSeconds;

    /** @var list<array{0: float, 1: float}>|null WGS84 [lat, lon] pairs */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $geometry = null;

    #[ORM\Column(length: 20)]
    private string $source;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(TripDay $day, string $profile, int $distanceMeters, int $durationSeconds, string $source)
    {
        $this->day = $day;
        $this->profile = $profile;
        $this->distanceMeters = $distanceMeters;
        $this->durationSeconds = $durationSeconds;
        $this->source = $source;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDay(): TripDay
    {
        return $this->day;
    }

    public function getFromActivity(): ?TripActivity
    {
        return $this->fromActivity;
    }

    public function setFromActivity(?TripActivity $fromActivity): void
    {
        $this->fromActivity = $fromActivity;
    }

    public function getToActivity(): ?TripActivity
    {
        return $this->toActivity;
    }

    public function setToActivity(?TripActivity $toActivity): void
    {
        $this->toActivity = $toActivity;
    }

    public function getTransitStop(): ?TransitStop
    {
        return $this->transitStop;
    }

    public function setTransitStop(?TransitStop $transitStop): void
    {
        $this->transitStop = $transitStop;
    }

    public function getProfile(): string
    {
        return $this->profile;
    }

    public function getDistanceMeters(): int
    {
        return $this->distanceMeters;
    }

    public function getDurationSeconds(): int
    {
        return $this->durationSeconds;
    }

    /** @return list<array{0: float, 1: float}>|null */
    public function getGeometry(): ?array
    {
        return $this->geometry;
    }

    /** @param list<array{0: float, 1: float}>|null $geometry */
    public function setGeometry(?array $geometry): void
    {
        $this->geometry = $geometry;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
