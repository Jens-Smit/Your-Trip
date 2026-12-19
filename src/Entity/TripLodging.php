<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TripLodgingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * RI-1: accommodation a user took over from the recommendations into the
 * trip plan. References the destination's Accommodation record (OSM
 * tourism import). Costs are optional manual user input; nothing is invented.
 */
#[ORM\Entity(repositoryClass: TripLodgingRepository::class)]
class TripLodging
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lodgings')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Trip $trip;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Accommodation $accommodation;

    #[ORM\Column]
    private int $checkInDayIndex;

    #[ORM\Column]
    private int $checkOutDayIndex;

    #[ORM\Column(nullable: true)]
    private ?int $estimatedCostMinor = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(Trip $trip, Accommodation $accommodation, int $checkInDayIndex, int $checkOutDayIndex)
    {
        $this->trip = $trip;
        $this->accommodation = $accommodation;
        $this->checkInDayIndex = $checkInDayIndex;
        $this->checkOutDayIndex = $checkOutDayIndex;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrip(): Trip
    {
        return $this->trip;
    }

    public function getAccommodation(): Accommodation
    {
        return $this->accommodation;
    }

    public function getCheckInDayIndex(): int
    {
        return $this->checkInDayIndex;
    }

    public function getCheckOutDayIndex(): int
    {
        return $this->checkOutDayIndex;
    }

    public function getEstimatedCostMinor(): ?int
    {
        return $this->estimatedCostMinor;
    }

    public function setEstimatedCostMinor(?int $estimatedCostMinor): void
    {
        $this->estimatedCostMinor = $estimatedCostMinor;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
