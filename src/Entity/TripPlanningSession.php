<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TripPlanningSessionRepository;
use App\Dto\TripPlanningRequest;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TripPlanningSessionRepository::class)]
#[ORM\Table(name: 'trip_planning_session')]
#[ORM\UniqueConstraint(name: 'planning_session_token_idx', columns: ['token'])]
class TripPlanningSession
{
    public const int TTL_HOURS = 48;
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 64, unique: true)]
    private string $token;

    #[ORM\Column(length: 100)]
    private string $destinationSlug;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    private array $payload;

    #[ORM\Column(length: 20)]
    private string $status = 'generating';

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $warnings = [];

    /** M1: user-facing progress or failure message, e.g. while the
     *  destination enrichment is still catching up. Null when the session
     *  needs no explanation. */
    #[ORM\Column(length: 500, nullable: true)]
    private ?string $message = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    /** AP-3: transparency flag marking the draft as AI-supported. */
    #[ORM\Column]
    private bool $usedAi = false;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Trip $trip = null;

    /** Planning sessions always belong to the authenticated user who
     *  created them. Nullable only for legacy rows created before the
     *  login requirement was introduced. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    public function __construct(string $token, string $destinationSlug, TripPlanningRequest $request, bool $allowAi = true)
    {
        $this->token = $token;
        $this->destinationSlug = $destinationSlug;
        $this->payload = [
            'startDate' => $request->startDate?->format('Y-m-d'),
            'endDate' => $request->endDate?->format('Y-m-d'),
            'adults' => $request->adults,
            'children' => $request->children,
            'interests' => $request->interests,
            'notes' => $request->notes,
            'budgetTotalMinor' => $request->budgetTotalMinor,
            'currency' => $request->currency,
            'mobility' => $request->mobility,
            'allowAi' => $allowAi,
        ];
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->expiresAt = $this->createdAt->modify(sprintf('+%d hours', self::TTL_HOURS));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getDestinationSlug(): string
    {
        return $this->destinationSlug;
    }

    /** @return array<string, mixed> */
    public function getPayload(): array
    {
        /** @var array<string, mixed> $payload */
        $payload = $this->payload;

        return $payload;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    /** @return list<string> */
    public function getWarnings(): array
    {
        return $this->warnings;
    }

    /** @param list<string> $warnings */
    public function setWarnings(array $warnings): void
    {
        $this->warnings = $warnings;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(?string $message): void
    {
        $this->message = $message;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(\DateTimeImmutable $expiresAt): void
    {
        $this->expiresAt = $expiresAt;
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $this->expiresAt <= $now;
    }

    /** AP-3: whether the AI provider was allowed for this session. */
    public function aiAllowed(): bool
    {
        $allowAi = $this->payload['allowAi'] ?? true;

        return is_bool($allowAi) ? $allowAi : true;
    }

    public function usedAi(): bool
    {
        return $this->usedAi;
    }

    public function setUsedAi(bool $usedAi): void
    {
        $this->usedAi = $usedAi;
    }

    public function getTrip(): ?Trip
    {
        return $this->trip;
    }

    public function setTrip(?Trip $trip): void
    {
        $this->trip = $trip;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): void
    {
        $this->user = $user;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user !== null && $this->user->getId() === $user->getId();
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }
}
