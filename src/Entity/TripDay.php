<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TripDayRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TripDayRepository::class)]
class TripDay
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'days')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Trip $trip;

    #[ORM\Column]
    private int $dayIndex;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $date = null;

    /** @var Collection<int, TripActivity> */
    #[ORM\OneToMany(mappedBy: 'day', targetEntity: TripActivity::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['startMinutes' => 'ASC'])]
    private Collection $activities;

    /** @var Collection<int, TripRouteSegment> */
    #[ORM\OneToMany(mappedBy: 'day', targetEntity: TripRouteSegment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $routeSegments;

    public function __construct(Trip $trip, int $dayIndex)
    {
        $this->routeSegments = new ArrayCollection();
        $this->trip = $trip;
        $this->dayIndex = $dayIndex;
        $this->activities = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrip(): Trip
    {
        return $this->trip;
    }

    public function getDayIndex(): int
    {
        return $this->dayIndex;
    }

    public function getDate(): ?\DateTimeImmutable
    {
        return $this->date;
    }

    public function setDate(?\DateTimeImmutable $date): void
    {
        $this->date = $date;
    }

    /** @return Collection<int, TripActivity> */
    public function getActivities(): Collection
    {
        return $this->activities;
    }

    public function addActivity(TripActivity $activity): void
    {
        if (!$this->activities->contains($activity)) {
            $this->activities->add($activity);
        }
    }

    public function removeActivity(TripActivity $activity): void
    {
        $this->activities->removeElement($activity);
    }

    public function getCostMinor(): int
    {
        $total = 0;
        foreach ($this->activities as $activity) {
            $total += $activity->getEstimatedCostMinor() ?? 0;
        }

        return $total;
    }

    /** @return Collection<int, TripRouteSegment> */
    public function getRouteSegments(): Collection
    {
        return $this->routeSegments;
    }

    public function addRouteSegment(TripRouteSegment $segment): void
    {
        if (!$this->routeSegments->contains($segment)) {
            $this->routeSegments->add($segment);
        }
    }
}
