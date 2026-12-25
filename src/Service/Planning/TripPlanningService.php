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
 * Orchestrates trip draft generation. AI drafts are the regular path; when
 * the AI limit or token budget is exhausted, a deterministic default draft
 * is created instead and transparently labelled as built without AI
 * (Betreiber-Entscheidung, replaces "KI-Pflicht" requirement 1).
 * Provider failures fall back to the same deterministic default draft so the
 * user always receives a usable travel plan. Plausibility validation and
 * usage accounting (AP-3) always run.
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
        private readonly DeterministicTripDraftGenerator $fallbackGenerator,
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
            $this->logger->warning('AI generation skipped (rate limit or token budget exhausted); creating deterministic default draft without AI.');

            return $this->createFallbackDraft(
                $destination,
                $request,
                $places,
                $activities,
                'Dieser Entwurf wurde ohne KI erstellt, weil dein KI-Limit erschöpft ist. Er nutzt ausschließlich die vorhandenen Orte des Reiseziels.',
            );
        }

        try {
            $draft = $this->aiGenerator->generate($destination, $request, $places, $activities);
        } catch (\Throwable $exception) {
            $this->logger->warning('AI trip draft generation failed; creating deterministic default draft without AI.', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->createFallbackDraft(
                $destination,
                $request,
                $places,
                $activities,
                'Dieser Entwurf wurde ohne KI erstellt, weil die KI-Planung nicht erreichbar war (Anbieter nicht erreichbar oder Limit erreicht). Er nutzt ausschließlich die vorhandenen Orte des Reiseziels.',
            );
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

    /**
     * @param list<Place>     $places
     * @param list<Activity> $activities
     *
     * @return array{draft: TripDraft, warnings: list<string>, usedAi: bool}
     */
    private function createFallbackDraft(
        Destination $destination,
        TripPlanningRequest $request,
        array $places,
        array $activities,
        string $warning,
    ): array {
        $startedAt = microtime(true);
        $this->recordUsage(false, AiGenerationUsage::PURPOSE_TRIP_PLANNER, AiGenerationUsage::STATUS_FALLBACK, $startedAt);
        $draft = $this->fallbackGenerator->generate($destination, $request, $places, $activities);

        return [
            'draft' => $draft,
            'warnings' => array_merge(
                [$warning],
                $this->validator->validate($draft, $places, $activities),
            ),
            'usedAi' => false,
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
