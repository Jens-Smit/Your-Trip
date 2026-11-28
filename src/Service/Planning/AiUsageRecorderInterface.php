<?php

declare(strict_types=1);

namespace App\Service\Planning;

interface AiUsageRecorderInterface
{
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
    ): void;
}
