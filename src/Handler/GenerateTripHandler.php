<?php

declare(strict_types=1);

namespace App\Handler;

use App\Dto\TripPlanningRequest;
use App\Entity\TripPlanningSession;
use App\Message\EnrichDestinationMessage;
use App\Message\GenerateTripMessage;
use App\Message\GenerateTripRouteSegmentsMessage;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripPlanningSessionRepository;
use App\Service\Planning\PlanningCandidateFilter;
use App\Service\Planning\TripPlanningService;
use App\Service\Trip\TripDraftPersister;
use Doctrine\DBAL\Exception as DBALException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DelayStamp;

#[AsMessageHandler]
final class GenerateTripHandler
{
    /** M1: number of times the generation is postponed while the
     * destination enrichment catches up. After these retries the session
     * fails transparently instead of waiting forever. */
    private const int MAX_ENRICHMENT_RETRIES = 3;

    public function __construct(
        private readonly TripPlanningSessionRepository $sessionRepository,
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly TripPlanningService $planningService,
        private readonly PlanningCandidateFilter $candidateFilter,
        private readonly TripDraftPersister $draftPersister,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(GenerateTripMessage $message): void
    {
        $token = $message->sessionToken;
        $attempt = max(1, $message->attempt);
        $tokenPrefix = substr($token, 0, 8);

        $retryMessage = null;
        $enrichMessage = null;
        $segmentsMessage = null;
        $retryStamps = [];

        $this->entityManager->wrapInTransaction(function () use ($token, $tokenPrefix, $attempt, &$retryMessage, &$retryStamps, &$enrichMessage, &$segmentsMessage): void {
            $session = $this->sessionRepository->findOneByToken($token);
            if ($session === null) {
                $this->logger->warning('GenerateTripMessage for unknown session.', ['token_prefix' => $tokenPrefix]);

                return;
            }

            $sessionId = $session->getId();
            if ($sessionId !== null) {
                try {
                    /** @var TripPlanningSession|null $lockedSession */
                    $lockedSession = $this->entityManager->find(
                        TripPlanningSession::class,
                        $sessionId,
                        LockMode::PESSIMISTIC_WRITE,
                    );
                    $session = $lockedSession ?? $session;
                } catch (DBALException) {
                    // Databases without SELECT ... FOR UPDATE support (e.g. SQLite in tests)
                    // fall back to the unlocked session; production uses PostgreSQL.
                }
            }

            if ($session->getTrip() !== null) {
                return;
            }

            $destination = $this->destinationRepository->findOneBySlug($session->getDestinationSlug());
            if ($destination === null) {
                $session->setStatus('failed');
                $session->setMessage('Das Reiseziel konnte nicht mehr gefunden werden. Bitte starte die Planung erneut.');

                return;
            }

            $places = $this->placeRepository->findByDestination($destination);

            if ($places === [] && $this->activityRepository->countForDestination($destination) === 0) {
                // M1: freshly created destinations are enriched asynchronously;
                // the generation waits for usable content instead of building
                // a trip from an empty place list.
                $this->logger->info('Trip generation postponed: destination has no usable content yet.', [
                    'slug' => $destination->getSlug(),
                    'attempt' => $attempt,
                ]);

                if ($attempt > self::MAX_ENRICHMENT_RETRIES) {
                    $session->setStatus('failed');
                    $session->setMessage(sprintf(
                        'Für "%s" liegen noch keine Orte oder Aktivitäten vor. Die Datenanreicherung des Reiseziels dauert länger als erwartet. Bitte versuche es in wenigen Minuten erneut.',
                        $destination->getName(),
                    ));

                    return;
                }

                $session->setMessage(sprintf(
                    'Die Datenanreicherung für "%s" läuft noch. Die KI-Planung startet automatisch erneut (Versuch %d von %d).',
                    $destination->getName(),
                    $attempt + 1,
                    self::MAX_ENRICHMENT_RETRIES + 1,
                ));
                $delaySeconds = $this->retryDelaySeconds($attempt);
                $retryMessage = new GenerateTripMessage($token, $attempt + 1);
                $retryStamps = [new DelayStamp($delaySeconds * 1000)];
                $enrichMessage = $destination->getId() !== null
                    && $destination->getLatitude() !== null
                    && $destination->getLongitude() !== null
                    ? new EnrichDestinationMessage((int) $destination->getId())
                    : null;

                return;
            }

            $activities = $this->activityRepository->findReferencableByDestination($destination);
            $request = $this->buildRequest($session->getPayload());
            $request->destinationSlug = $destination->getSlug();

            // P1: Relevanzfilter vor dem Prompt - Interessen (Kategorie),
            // Entfernung (mobilitaetsgewichtet) und Obergrenzen, damit der
            // Prompt strukturiert bleibt, auch wenn ein Ziel viele Objekte hat.
            $candidates = $this->candidateFilter->filter($destination, $request, $places, $activities);

            try {
                $result = $this->planningService->createDraft($destination, $request, $candidates['places'], $session->aiAllowed(), $candidates['activities']);
            } catch (\Throwable $exception) {
                $this->logger->error('Trip draft generation failed.', ['exception' => $exception->getMessage()]);
                $session->setStatus('failed');
                $session->setMessage(null);

                return;
            }

            $trip = $this->draftPersister->persistDraft(
                $result['draft'],
                sprintf('Reise nach %s', $destination->getName()),
                $session->getPayload(),
                $places,
                $activities,
            );
            $trip->setDestination($destination);

            // RI-7: Streckensegmente entstehen asynchron ausserhalb des
            // Render-Pfads; ohne Routing-Daten bleibt die Luftlinie.
            $segmentsMessage = new GenerateTripRouteSegmentsMessage((int) $trip->getId());

            $session->setTrip($trip);
            $session->setUsedAi($result['usedAi']);
            $session->setWarnings($result['warnings']);
            $session->setStatus('completed');
            $session->setMessage(null);
        });

        // M1: dispatches happen strictly outside the database transaction so
        // the pessimistic session lock is not extended by messaging.
        if ($segmentsMessage !== null) {
            $this->messageBus->dispatch($segmentsMessage);
        }

        if ($enrichMessage !== null) {
            try {
                $this->messageBus->dispatch($enrichMessage);
            } catch (\Throwable $exception) {
                $this->logger->warning('Enrichment dispatch during trip generation retry failed.', [
                    'token_prefix' => $tokenPrefix,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        if ($retryMessage !== null) {
            try {
                $this->messageBus->dispatch($retryMessage, $retryStamps);
            } catch (\Throwable $exception) {
                $this->logger->error('Re-dispatch of GenerateTripMessage failed.', [
                    'token_prefix' => $tokenPrefix,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        $this->entityManager->clear();
    }

    /** M1: delay before the next generation attempt; grows with every retry. */
    private function retryDelaySeconds(int $attempt): int
    {
        return match ($attempt) {
            1 => 60,
            2 => 120,
            default => 240,
        };
    }

    /** @param array<string, mixed> $payload */
    private function buildRequest(array $payload): TripPlanningRequest
    {
        $request = new TripPlanningRequest();
        $request->startDate = isset($payload['startDate']) && is_string($payload['startDate']) && $payload['startDate'] !== ''
            ? new \DateTimeImmutable($payload['startDate'], new \DateTimeZone('UTC'))
            : null;
        $request->endDate = isset($payload['endDate']) && is_string($payload['endDate']) && $payload['endDate'] !== ''
            ? new \DateTimeImmutable($payload['endDate'], new \DateTimeZone('UTC'))
            : null;
        $request->adults = is_int($payload['adults'] ?? null) ? $payload['adults'] : 2;
        $request->children = is_int($payload['children'] ?? null) ? $payload['children'] : 0;
        $request->interests = isset($payload['interests']) && is_array($payload['interests'])
            ? array_values(array_filter($payload['interests'], is_string(...)))
            : [];
        $request->notes = is_string($payload['notes'] ?? null) ? $payload['notes'] : null;
        $request->budgetTotalMinor = is_int($payload['budgetTotalMinor'] ?? null) ? $payload['budgetTotalMinor'] : null;
        $request->currency = is_string($payload['currency'] ?? null) ? $payload['currency'] : 'EUR';
        $request->mobility = is_string($payload['mobility'] ?? null) ? $payload['mobility'] : TripPlanningRequest::MOBILITY_PUBLIC;

        return $request;
    }
}
