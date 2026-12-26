<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\AI\TripPlannerAgentInterface;
use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Dto\TripDayProposal;
use App\Entity\Activity;
use App\Entity\AiGenerationUsage;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Service\Planning\AiUsageGuard;
use App\Service\Planning\AiUsageRecorderInterface;
use App\Service\Planning\InvalidTripDraftException;
use App\Service\Planning\TripDraftValidator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

/**
 * KI-Anpassung eines einzelnen Reisetags (Nutzerwunsch: "per KI den
 * einzelnen Tag anpassen"). Der Ablauf ist bewusst zweistufig:
 *
 *  1. propose(): erzeugt einen Vorschlag aus der existing Struktur plus
 *     Nutzeranweisung, validiert ihn strukturell (wie jeden KI-Entwurf)
 *     und legt ihn kurzzeitig im Cache ab. Die Reise bleibt unberührt.
 *  2. apply(): ersetzt die Aktivitäten des Tags erst nach expliziter
 *     Bestätigung durch den Nutzer (Regel 9 der Agent-Guidelines).
 */
final class AiDayAdapter
{
    private const string CACHE_PREFIX = 'trip_day_proposal_';
    private const int PROPOSAL_TTL_SECONDS = 900;

    public function __construct(
        private readonly TripPlannerAgentInterface $agent,
        private readonly AiUsageGuard $usageGuard,
        private readonly AiUsageRecorderInterface $usageRecorder,
        private readonly TripDraftValidator $validator,
        private readonly EntityManagerInterface $entityManager,
        private readonly CacheItemPoolInterface $pool,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Erzeugt einen KI-Vorschlag für einen einzelnen Tag. Wirft bei
     * nicht verfügbarer KI oder ungültiger Antwort eine Exception mit
     * nutzerlesbarer Meldung; die Reise bleibt unverändert.
     *
     * @param list<Place>   $places     Orte des Reiseziels
     * @param list<Activity> $activities Anreicherungs-Aktivitäten des Reiseziels
     */
    public function propose(Trip $trip, TripDay $day, string $instruction, array $places, array $activities): TripDayProposal
    {
        if (!$this->usageGuard->allowsAiCall()) {
            throw new AiDayUnavailableException('Die KI-Planung ist derzeit nicht verfügbar (Limit oder Budget erschöpft). Bitte versuche es später erneut.');
        }

        $prompt = $this->buildPrompt($trip, $day, $instruction, $places, $activities);
        $raw = $this->agent->generatePlanJson($prompt);
        $proposal = $this->parseResponse($raw, $day->getDayIndex(), $instruction);

        $draft = new TripDraft(
            '',
            [new TripDraftDay($day->getDayIndex(), $proposal->activities)],
            1,
            $trip->getBudgetTotalMinor(),
            $trip->getCurrency(),
        );
        $warnings = $this->validator->validate($draft, $places, $activities);
        $proposal = new TripDayProposal($proposal->dayIndex, $proposal->instruction, $proposal->activities, $warnings);

        $tokenUsage = $this->agent->lastTokenUsage();
        $this->usageGuard->consume(is_array($tokenUsage) && is_int($tokenUsage['total_tokens'] ?? null) ? $tokenUsage['total_tokens'] : 0);
        try {
            $this->usageRecorder->record(
                AiGenerationUsage::PURPOSE_TRIP_PLANNER,
                true,
                'mistral',
                null,
                'trip_planner.day-adaptation.v1',
                AiGenerationUsage::STATUS_SUCCESS,
                is_array($tokenUsage) ? $tokenUsage : null,
                null,
            );
        } catch (\Throwable $exception) {
            $this->logger->warning('AI day adaptation usage recording failed.', ['exception' => $exception->getMessage()]);
        }

        return $proposal;
    }

    public function storeProposal(Trip $trip, TripDay $day, TripDayProposal $proposal): void
    {
        $item = $this->pool->getItem(self::CACHE_PREFIX . $this->cacheKey($trip, $day));
        $item->set($proposal);
        $item->expiresAfter(self::PROPOSAL_TTL_SECONDS);
        $this->pool->save($item);
    }

    public function fetchProposal(Trip $trip, TripDay $day): ?TripDayProposal
    {
        $item = $this->pool->getItem(self::CACHE_PREFIX . $this->cacheKey($trip, $day));
        $proposal = $item->get();

        return $proposal instanceof TripDayProposal ? $proposal : null;
    }

    public function clearProposal(Trip $trip, TripDay $day): void
    {
        $this->pool->deleteItem(self::CACHE_PREFIX . $this->cacheKey($trip, $day));
    }

    /**
     * Wendet einen bestätigten Vorschlag an: ersetzt alle Aktivitäten
     * des Tags durch die vorgeschlagenen (Orte/Anreicherungs-Aktivitäten
     * werden wie beim Entwurf verknüpft).
     *
     * @param list<Place>     $places
     * @param list<Activity> $activities
     */
    public function apply(Trip $trip, TripDay $day, TripDayProposal $proposal, array $places, array $activities): void
    {
        if ($proposal->dayIndex !== $day->getDayIndex()) {
            throw new \InvalidArgumentException('Der Vorschlag passt nicht zu diesem Tag.');
        }

        foreach (array_values($day->getActivities()->toArray()) as $existing) {
            \assert($existing instanceof TripActivity);
            $day->getActivities()->removeElement($existing);
            $this->entityManager->remove($existing);
        }

        $placesBySlug = [];
        foreach ($places as $place) {
            $placesBySlug[$place->getSlug()] = $place;
        }

        $activitiesByExternalId = [];
        foreach ($activities as $activity) {
            $externalId = $activity->getExternalId();
            if ($externalId !== null) {
                $activitiesByExternalId[$externalId] = $activity;
            }
        }

        foreach ($proposal->activities as $draftActivity) {
            $tripActivity = new TripActivity(
                $day,
                $draftActivity->title,
                $draftActivity->startMinutes,
                $draftActivity->durationMinutes,
            );
            $tripActivity->setDescription($draftActivity->description);
            $tripActivity->setEstimatedCostMinor($draftActivity->estimatedCostMinor);
            $tripActivity->setPlace($draftActivity->placeSlug !== null ? ($placesBySlug[$draftActivity->placeSlug] ?? null) : null);
            $tripActivity->setActivity($draftActivity->activityId !== null ? ($activitiesByExternalId[$draftActivity->activityId] ?? null) : null);
            $day->addActivity($tripActivity);
            $this->entityManager->persist($tripActivity);
        }

        $this->entityManager->flush();
    }

    /**
     * @param list<Place>     $places
     * @param list<Activity> $activities
     */
    private function buildPrompt(Trip $trip, TripDay $day, string $instruction, array $places, array $activities): string
    {
        $destination = $trip->getDestination();

        $currentLines = [];
        foreach ($day->getActivities() as $activity) {
            $currentLines[] = sprintf(
                '- %02d:%02d, %d min, "%s"%s',
                intdiv($activity->getStartMinutes(), 60),
                $activity->getStartMinutes() % 60,
                $activity->getDurationMinutes(),
                $activity->getTitle(),
                $activity->getPlace() !== null ? sprintf(' (Ort: %s)', $activity->getPlace()->getName()) : '',
            );
        }

        $placeLines = [];
        foreach ($places as $place) {
            $placeLines[] = sprintf(
                '- slug: %s | name: %s | category: %s | lat: %.5f | lon: %.5f | duration: %d min',
                $place->getSlug(),
                $place->getName(),
                $place->getCategory(),
                $place->getLatitude(),
                $place->getLongitude(),
                $place->getVisitDurationMinutes() ?? 90,
            );
        }

        $activityLines = [];
        foreach ($activities as $activity) {
            $externalId = $activity->getExternalId();
            if ($externalId === null) {
                continue;
            }

            $activityLines[] = sprintf(
                '- activityId: %s | name: %s | category: %s | lat: %.5f | lon: %.5f',
                $externalId,
                $activity->getName(),
                $activity->getCategory(),
                $activity->getLatitude(),
                $activity->getLongitude(),
            );
        }

        $lines = [
            'Revise the plan for exactly one day of an existing trip.',
            sprintf('Destination: %s', $destination !== null ? $destination->getName() : $trip->getTitle()),
            sprintf('Day to revise: dayIndex %d', $day->getDayIndex()),
            'Current plan of that day:',
            ...($currentLines === [] ? ['- (empty)'] : $currentLines),
            sprintf('Traveller instruction for the revision: %s', $instruction !== '' ? $instruction : 'no specific instruction'),
            'Available places (use only these, reference via "placeSlug"):',
            ...($placeLines === [] ? ['- none'] : $placeLines),
            'Available activities (use only these; reference them via "activityId"):',
            ...($activityLines === [] ? ['- none'] : $activityLines),
            'Each plan activity references either a place via "placeSlug" or an activity via "activityId"; never invent places, names or values.',
            sprintf('Respond only with the JSON structure defined in your instructions, containing exactly one day with dayIndex %d.', $day->getDayIndex()),
        ];

        return implode("\n", $lines);
    }

    private function parseResponse(string $raw, int $dayIndex, string $instruction): TripDayProposal
    {
        $trimmed = trim($raw);
        $trimmed = preg_replace('/^```(?:json)?\s*/', '', $trimmed) ?? $trimmed;
        $trimmed = preg_replace('/\s*```$/', '', $trimmed) ?? $trimmed;

        try {
            $decoded = json_decode($trimmed, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new AiDayUnavailableException('Die KI-Antwort war leider nicht verwertbar. Bitte versuche es erneut.');
        }

        if (!is_array($decoded)) {
            throw new AiDayUnavailableException('Die KI-Antwort war leider nicht verwertbar. Bitte versuche es erneut.');
        }

        $daysRaw = $decoded['days'] ?? null;
        if (!is_array($daysRaw) || $daysRaw === []) {
            throw new AiDayUnavailableException('Die KI-Antwort enthält keinen Tagesplan. Bitte versuche es erneut.');
        }

        foreach ($daysRaw as $dayRaw) {
            if (!is_array($dayRaw) || ($dayRaw['dayIndex'] ?? null) !== $dayIndex) {
                continue;
            }

            $activitiesRaw = $dayRaw['activities'] ?? null;
            if (!is_array($activitiesRaw) || $activitiesRaw === []) {
                throw new AiDayUnavailableException('Die KI-Antwort enthält keine Aktivitäten. Bitte versuche es erneut.');
            }

            $draftActivities = [];
            foreach ($activitiesRaw as $activityRaw) {
                $draftActivities[] = $this->mapActivity($activityRaw);
            }

            return new TripDayProposal($dayIndex, $instruction, $draftActivities);
        }

        throw new AiDayUnavailableException('Die KI-Antwort enthält keinen Plan für diesen Tag. Bitte versuche es erneut.');
    }

    /** @param mixed $activityRaw */
    private function mapActivity(mixed $activityRaw): TripDraftActivity
    {
        if (!is_array($activityRaw)) {
            throw new InvalidTripDraftException('AI response contains an invalid activity entry.');
        }

        $title = $activityRaw['title'] ?? null;
        $startMinutes = $activityRaw['startMinutes'] ?? null;
        $durationMinutes = $activityRaw['durationMinutes'] ?? null;

        if (!is_string($title) || $title === '' || !is_int($startMinutes) || !is_int($durationMinutes)) {
            throw new AiDayUnavailableException('Die KI-Antwort enthält eine unvollständige Aktivität. Bitte versuche es erneut.');
        }

        $description = $activityRaw['description'] ?? null;
        $placeSlug = $activityRaw['placeSlug'] ?? null;
        $cost = $activityRaw['estimatedCostMinor'] ?? null;
        $activityId = $activityRaw['activityId'] ?? null;

        return new TripDraftActivity(
            $title,
            is_string($description) ? $description : null,
            is_string($placeSlug) && $placeSlug !== '' ? $placeSlug : null,
            max(0, $startMinutes),
            max(0, $durationMinutes),
            is_int($cost) ? max(0, $cost) : null,
            is_string($activityId) && $activityId !== '' ? $activityId : null,
        );
    }

    private function cacheKey(Trip $trip, TripDay $day): string
    {
        return hash('sha256', sprintf('%d.%d', $trip->getId() ?? 0, $day->getId() ?? 0));
    }
}
