<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Entity\Place;
use Psr\Log\LoggerInterface;

/**
 * Orchestrates trip draft generation: primary AI generator with
 * deterministic fallback, plus plausibility validation.
 */
final class TripPlanningService
{
    public function __construct(
        private readonly AiTripDraftGenerator $aiGenerator,
        private readonly DeterministicTripDraftGenerator $fallbackGenerator,
        private readonly TripDraftValidator $validator,
        private readonly LoggerInterface $logger,
        private readonly string $plannerModel,
    ) {
    }

    /**
     * @param list<Place> $places
     *
     * @return array{draft: TripDraft, warnings: list<string>, usedAi: bool, aiStatus: string, aiModel: ?string, aiDurationMs: int, aiError: ?string}
     */
    public function createDraft(Destination $destination, TripPlanningRequest $request, array $places): array
    {
        $usedAi = false;
        $draft = null;
        $aiError = null;
        $durationMs = 0;

        $startedAt = microtime(true);
        $aiModel = $this->plannerModel;

        try {
            $draft = $this->aiGenerator->generate($destination, $request, $places);
            $usedAi = true;
        } catch (\Throwable $exception) {
            $aiError = mb_substr($exception->getMessage(), 0, 255);
            $this->logger->warning('AI trip draft generation failed, using deterministic fallback.', [
                'exception' => $exception->getMessage(),
            ]);
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($draft === null) {
            $startedAt = microtime(true);
            $draft = $this->fallbackGenerator->generate($destination, $request, $places);
            $durationMs += (int) round((microtime(true) - $startedAt) * 1000);
        }

        $warnings = $this->validator->validate($draft, $places, $request);

        return [
            'draft' => $draft,
            'warnings' => $warnings,
            'usedAi' => $usedAi,
            'aiStatus' => $usedAi ? 'ai' : ($aiError !== null ? 'fallback_error' : 'fallback'),
            'aiModel' => $usedAi ? $aiModel : null,
            'aiDurationMs' => $durationMs,
            'aiError' => $aiError,
        ];
    }
}
