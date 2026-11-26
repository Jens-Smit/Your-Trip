<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TripRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TripRepository::class)]
final class Trip
{
    public const string STATUS_DRAFT = 'draft';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $title;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Destination $destination = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_DRAFT;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $startDate = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $endDate = null;

    #[ORM\Column]
    private int $adults;

    #[ORM\Column]
    private int $children;

    #[ORM\Column(nullable: true)]
    private ?int $budgetTotalMinor = null;

    #[ORM\Column(length: 3)]
    private string $currency = 'EUR';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, TripDay> */
    #[ORM\OneToMany(mappedBy: 'trip', targetEntity: TripDay::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['dayIndex' => 'ASC'])]
    private Collection $days;

    public function __construct(string $title, int $adults, int $children)
    {
        $this->title = $title;
        $this->adults = $adults;
        $this->children = $children;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->days = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getDestination(): ?Destination
    {
        return $this->destination;
    }

    public function setDestination(?Destination $destination): void
    {
        $this->destination = $destination;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getStartDate(): ?\DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(?\DateTimeImmutable $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function getEndDate(): ?\DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(?\DateTimeImmutable $endDate): void
    {
        $this->endDate = $endDate;
    }

    public function getAdults(): int
    {
        return $this->adults;
    }

    public function getChildren(): int
    {
        return $this->children;
    }

    public function getBudgetTotalMinor(): ?int
    {
        return $this->budgetTotalMinor;
    }

    public function setBudgetTotalMinor(?int $budgetTotalMinor): void
    {
        $this->budgetTotalMinor = $budgetTotalMinor;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): void
    {
        $this->currency = $currency;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, TripDay> */
    public function getDays(): Collection
    {
        return $this->days;
    }

    public function addDay(TripDay $day): void
    {
        if (!$this->days->contains($day)) {
            $this->days->add($day);
        }
    }

    public function removeDay(TripDay $day): void
    {
        $this->days->removeElement($day);
    }

    public function getPlannedCostMinor(): int
    {
        $total = 0;
        foreach ($this->days as $day) {
            $total += $day->getCostMinor();
        }

        return $total;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user !== null && $this->user->getId() === $user->getId();
    }
}
