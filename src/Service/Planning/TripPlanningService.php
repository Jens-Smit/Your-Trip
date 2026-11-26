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
    ) {
    }

    /**
     * @param list<Place> $places
     *
     * @return array{draft: TripDraft, warnings: list<string>, usedAi: bool}
     */
    public function createDraft(Destination $destination, TripPlanningRequest $request, array $places): array
    {
        $usedAi = false;
        $draft = null;

        try {
            $draft = $this->aiGenerator->generate($destination, $request, $places);
            $usedAi = true;
        } catch (\Throwable $exception) {
            $this->logger->warning('AI trip draft generation failed, using deterministic fallback.', [
                'exception' => $exception->getMessage(),
            ]);
        }

        $draft ??= $this->fallbackGenerator->generate($destination, $request, $places);

        $warnings = $this->validator->validate($draft, $places);

        return [
            'draft' => $draft,
            'warnings' => $warnings,
            'usedAi' => $usedAi,
        ];
    }
}
