<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Entity\AiGenerationUsage;
use App\Repository\AiGenerationUsageRepository;

/**
 * AP-3: persists usage accounting for one AI generation. Failures of the
 * recorder must never break generation for the user, so callers wrap the
 * call defensively.
 */
final class AiUsageRecorder implements AiUsageRecorderInterface
{
    public function __construct(
        private readonly AiGenerationUsageRepository $repository,
    ) {
    }

    /**
     * @param array{prompt_tokens?: int, completion_tokens?: int, total_tokens?: int}|null $tokenUsage
     */
    public function record(
        string $purpose,
        bool $usedAi,
        string $provider,
        ?string $model,
        string $promptVersion,
        string $resultStatus,
        ?array $tokenUsage,
        ?int $runtimeMs,
    ): void {
        $usage = new AiGenerationUsage($purpose, $usedAi, $provider, $resultStatus);
        $usage->setModel($model);
        $usage->setPromptVersion($promptVersion);
        $usage->setTokenUsage($tokenUsage);
        $usage->setRuntimeMs($runtimeMs);

        $this->repository->save($usage);
    }
}
