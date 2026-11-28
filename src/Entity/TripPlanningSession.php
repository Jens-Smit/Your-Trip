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

    #[ORM\Column(options: ['default' => false])]
    private bool $usedAi = false;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $aiModel = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $aiDurationMs = 0;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $aiStatus = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $aiError = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $warnings = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $expiresAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Trip $trip = null;

    public function __construct(string $token, string $destinationSlug, TripPlanningRequest $request)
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
        ];
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->expiresAt = $this->createdAt->modify(sprintf('+%d hours', self::TTL_HOURS));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function isUsedAi(): bool
    {
        return $this->usedAi;
    }

    public function setAiUsage(bool $usedAi, ?string $model, int $durationMs, string $status, ?string $error = null): void
    {
        $this->usedAi = $usedAi;
        $this->aiModel = $model !== null && $model !== '' ? mb_substr($model, 0, 100) : null;
        $this->aiDurationMs = max(0, $durationMs);
        $this->aiStatus = mb_substr($status, 0, 20);
        $this->aiError = $error !== null ? mb_substr($error, 0, 255) : null;
    }

    public function getAiStatus(): ?string
    {
        return $this->aiStatus;
    }

    public function getAiModel(): ?string
    {
        return $this->aiModel;
    }

    public function getAiError(): ?string
    {
        return $this->aiError;
    }

    public function getAiDurationMs(): int
    {
        return $this->aiDurationMs;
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

    public function getTrip(): ?Trip
    {
        return $this->trip;
    }

    public function setTrip(?Trip $trip): void
    {
        $this->trip = $trip;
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
