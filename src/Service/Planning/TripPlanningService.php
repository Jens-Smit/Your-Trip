<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\AI\TripPlannerAgentInterface;
use App\Dto\TripDraft;
use App\Entity\Activity;
use App\Entity\AiGenerationUsage;
use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Entity\Place;
use Psr\Log\LoggerInterface;

/**
 * Orchestrates trip draft generation. AI is mandatory (requirement 1):
 * without a working AI provider the generation fails explicitly instead of
 * degrading to a deterministic template. Plausibility validation and usage
 * accounting (AP-3) always run.
 */
final class TripPlanningService
{
    public function __construct(
        private readonly AiTripDraftGenerator $aiGenerator,
        private readonly TripDraftValidator $validator,
        private readonly TripPlannerAgentInterface $agent,
        private readonly AiUsageRecorderInterface $usageRecorder,
        private readonly AiUsageGuard $usageGuard,
        private readonly LoggerInterface $logger,
        private readonly string $plannerModel,
    ) {
    }

    /**
     * M2: places and enrichment activities form the two data pools the AI
     * plan is built from.
     *
     * @param list<Place>     $places
     * @param list<Activity> $activities
     *
     * @return array{draft: TripDraft, warnings: list<string>, usedAi: bool}
     */
    public function createDraft(Destination $destination, TripPlanningRequest $request, array $places, bool $allowAi = true, array $activities = []): array
    {
        $startedAt = microtime(true);

        $aiAllowed = $allowAi && $this->usageGuard->allowsAiCall();

        if (!$aiAllowed) {
            $this->logger->warning('AI generation skipped (rate limit or token budget exhausted); planning fails because AI is mandatory.');
            $this->recordUsage(false, AiGenerationUsage::PURPOSE_TRIP_PLANNER, AiGenerationUsage::STATUS_ERROR, $startedAt);
            throw new TripGenerationUnavailableException('KI-Planung derzeit nicht verfuegbar (Limit erreicht).');
        }

        try {
            $draft = $this->aiGenerator->generate($destination, $request, $places, $activities);
        } catch (\Throwable $exception) {
            $this->logger->warning('AI trip draft generation failed; planning fails because AI is mandatory.', [
                'exception' => $exception->getMessage(),
            ]);
            $this->recordUsage(false, AiGenerationUsage::PURPOSE_TRIP_PLANNER, AiGenerationUsage::STATUS_ERROR, $startedAt);
            throw new TripGenerationUnavailableException('KI-Planung fehlgeschlagen.', 0, $exception);
        }

        $tokenUsage = $this->agent->lastTokenUsage();
        $this->usageGuard->consume(is_array($tokenUsage) && is_int($tokenUsage['total_tokens'] ?? null) ? $tokenUsage['total_tokens'] : 0);
        $this->recordUsage(true, AiGenerationUsage::PURPOSE_TRIP_PLANNER, AiGenerationUsage::STATUS_SUCCESS, $startedAt);

        $warnings = $this->validator->validate($draft, $places, $activities);

        return [
            'draft' => $draft,
            'warnings' => $warnings,
            'usedAi' => true,
        ];
    }

    private function recordUsage(bool $usedAi, string $purpose, string $status, float $startedAt): void
    {
        $tokenUsage = $usedAi ? $this->agent->lastTokenUsage() : null;
        $model = is_array($tokenUsage) && isset($tokenUsage['model']) && is_string($tokenUsage['model'])
            ? $tokenUsage['model']
            : ($usedAi ? $this->plannerModel : null);

        try {
            $this->usageRecorder->record(
                $purpose,
                $usedAi,
                'mistral',
                $model,
                'trip_planner.v1',
                $status,
                $tokenUsage,
                (int) round((microtime(true) - $startedAt) * 1000),
            );
        } catch (\Throwable $exception) {
            $this->logger->warning('AI usage accounting failed (generation continues).', [
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
