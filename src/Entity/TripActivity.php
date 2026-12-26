<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TripActivityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TripActivityRepository::class)]
class TripActivity
{
    public const string KIND_ACTIVITY = 'activity';
    public const string KIND_MEAL = 'meal';

    /** @var list<string> */
    public const array KINDS = [self::KIND_ACTIVITY, self::KIND_MEAL];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'activities')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private TripDay $day;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Place $place = null;

    /** M2: enrichment activity the AI draft referenced (externalId), when
     *  the planned entry is an activity instead of a place. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Activity $activity = null;

    #[ORM\Column(length: 20, options: ['default' => 'activity'])]
    private string $kind = self::KIND_ACTIVITY;

    #[ORM\Column(length: 150)]
    private string $title;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private int $startMinutes;

    #[ORM\Column]
    private int $durationMinutes;

    #[ORM\Column(nullable: true)]
    private ?int $estimatedCostMinor = null;

    public function __construct(TripDay $day, string $title, int $startMinutes, int $durationMinutes)
    {
        $this->day = $day;
        $this->title = $title;
        $this->startMinutes = $startMinutes;
        $this->durationMinutes = $durationMinutes;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDay(): TripDay
    {
        return $this->day;
    }

    public function getPlace(): ?Place
    {
        return $this->place;
    }

    public function setPlace(?Place $place): void
    {
        $this->place = $place;
    }

    public function getActivity(): ?Activity
    {
        return $this->activity;
    }

    public function setActivity(?Activity $activity): void
    {
        $this->activity = $activity;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function setKind(string $kind): void
    {
        $this->kind = $kind;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function getStartMinutes(): int
    {
        return $this->startMinutes;
    }

    /** Drag-and-Drop-Reihenfolge: neue Startzeit nach dem Verschieben. */
    public function setStartMinutes(int $startMinutes): void
    {
        $this->startMinutes = max(0, min(1439, $startMinutes));
    }

    public function getDurationMinutes(): int
    {
        return $this->durationMinutes;
    }

    public function getEndMinutes(): int
    {
        return $this->startMinutes + $this->durationMinutes;
    }

    public function getEstimatedCostMinor(): ?int
    {
        return $this->estimatedCostMinor;
    }

    public function setEstimatedCostMinor(?int $cost): void
    {
        $this->estimatedCostMinor = $cost;
    }
}
