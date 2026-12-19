<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\AiGenerationUsageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * AP-3: usage and cost accounting for every AI generation (model,
 * token usage, runtime, fallback). Contains no user-generated content
 * and no personal data beyond the session reference.
 */
#[ORM\Entity(repositoryClass: AiGenerationUsageRepository::class)]
#[ORM\Table(name: 'ai_generation_usage')]
class AiGenerationUsage
{
    public const string PURPOSE_TRIP_PLANNER = 'trip_planner';
    public const string PURPOSE_COMPANION = 'companion';
    /** M4: AI activity suggestions for thin destinations. */
    public const string PURPOSE_ACTIVITY_SEEDER = 'activity_seeder';

    public const string STATUS_SUCCESS = 'success';
    public const string STATUS_FALLBACK = 'fallback';
    public const string STATUS_ERROR = 'error';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private string $purpose;

    #[ORM\Column]
    private bool $usedAi;

    #[ORM\Column(length: 30)]
    private string $provider;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $model = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $promptVersion = null;

    #[ORM\Column(length: 20)]
    private string $resultStatus;

    /** @var array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int}|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $tokenUsage = null;

    #[ORM\Column(nullable: true)]
    private ?int $runtimeMs = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        string $purpose,
        bool $usedAi,
        string $provider,
        string $resultStatus,
    ) {
        $this->purpose = $purpose;
        $this->usedAi = $usedAi;
        $this->provider = $provider;
        $this->resultStatus = $resultStatus;
        $this->createdAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPurpose(): string
    {
        return $this->purpose;
    }

    public function usedAi(): bool
    {
        return $this->usedAi;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): void
    {
        $this->model = $model;
    }

    public function getPromptVersion(): ?string
    {
        return $this->promptVersion;
    }

    public function setPromptVersion(?string $promptVersion): void
    {
        $this->promptVersion = $promptVersion;
    }

    public function getResultStatus(): string
    {
        return $this->resultStatus;
    }

    /** @return array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int}|null */
    public function getTokenUsage(): ?array
    {
        return $this->tokenUsage;
    }

    /** @param array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int}|null $tokenUsage */
    public function setTokenUsage(?array $tokenUsage): void
    {
        $this->tokenUsage = $tokenUsage;
    }

    public function getRuntimeMs(): ?int
    {
        return $this->runtimeMs;
    }

    public function setRuntimeMs(?int $runtimeMs): void
    {
        $this->runtimeMs = $runtimeMs;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
