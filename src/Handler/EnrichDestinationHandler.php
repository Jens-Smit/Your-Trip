<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Exception\GeoImportException;
use App\Exception\UnrecoverableGeoImportException;
use App\Message\EnrichDestinationMessage;
use App\Message\FetchDestinationImagesMessage;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Service\Ranking\RankingService;
use App\Tourism\AiActivitySeeder;
use App\Tourism\DestinationEnrichmentService;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class EnrichDestinationHandler
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationEnrichmentService $enrichmentService,
        private readonly \App\Wiki\WikiEnrichmentService $wikiEnrichmentService,
        private readonly GeoImportRunRepository $runRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly AiActivitySeeder $activitySeeder,
        private readonly Connection $connection,
        private readonly MessageBusInterface $messageBus,
        private readonly RankingService $rankingService,
        private readonly LoggerInterface $logger,
        /** M4: minimum activity count a destination should reach before AI seeding kicks in. */
        #[Autowire(param: 'app.enrich.min_activities')]
        private readonly int $minActivities = 3,
    ) {
    }

    public function __invoke(EnrichDestinationMessage $message): void
    {
        /** @var Destination|null $destination */
        $destination = $this->destinationRepository->find($message->destinationId);
        if ($destination === null) {
            $this->logger->warning('EnrichDestinationMessage for unknown destination.', ['destinationId' => $message->destinationId]);

            return;
        }

        $run = new GeoImportRun(GeoImportRun::SCOPE_ENRICH, DataSource::OPENSTREETMAP, $destination->getSlug());
        $this->runRepository->save($run);

        try {
            $result = $this->enrichmentService->enrich($destination, $run, $message->force);
        } catch (\Throwable $exception) {
            // Reihenfolge bewusst: erst die Ursache protokollieren, dann den
            // Lauf markieren. Nach einer DBAL-Ausnahme ist der EntityManager
            // geschlossen; ein fehlgeschlagenes Speichern darf die Ursache
            // nie verdraengen (war Ursache der 210 verdeckten Fehler).
            $this->logger->error('Destination enrichment failed.', ['slug' => $destination->getSlug(), 'exception' => $exception->getMessage()]);

            $run->markFailed($exception->getMessage());
            $this->markRunFailed($run, $exception->getMessage());

            // P1: Quoten-/Auth-/Konfigurationsfehler nicht automatisch
            // wiederholen; sonst verschaerfen Messenger-Retries die Last
            // auf den oeffentlichen Endpunkt zusaetzlich.
            if ($exception instanceof GeoImportException && !$exception->isRetryable()) {
                throw UnrecoverableGeoImportException::fromGeoImportException($exception);
            }

            throw $exception;
        }

        // M4: thin destinations (fewer activities than the configured
        // minimum) get AI-seeded activity suggestions on top. Seeding is
        // best effort and never fails the enrichment run.
        if ($this->activityRepository->countForDestination($destination) < $this->minActivities) {
            try {
                $seeded = $this->activitySeeder->seed($destination, $this->minActivities);
            } catch (\Throwable $exception) {
                $this->logger->warning('AI activity seeding failed (enrichment continues).', [
                    'slug' => $destination->getSlug(),
                    'exception' => $exception->getMessage(),
                ]);
                $seeded = 0;
            }

            if ($seeded > 0) {
                $result = array_merge($result, ['seeded_activities' => $seeded]);
                for ($i = 0; $i < $seeded; ++$i) {
                    $run->incrementActivities();
                }
            }
        }

        // Stufe 2 + 3 (KI-freie Anreicherung): Wikidata als Faktenanker
        // (Q-ID, Website, Commons-Kategorie, P18-Bildtitel) und Wikipedia-
        // Extrakte als Beschreibungstexte. Best effort - ein fehlgeschlagener
        // Wiki-Lookup laesst die Anreicherung nicht scheitern.
        try {
            $wikiResult = $this->wikiEnrichmentService->enrichDestination($destination);
            $wikiItems = $this->wikiEnrichmentService->enrichItems($destination);
            $result = array_merge($result, $wikiResult, $wikiItems);
        } catch (\Throwable $exception) {
            $this->logger->warning('Wiki enrichment failed (enrichment continues).', [
                'slug' => $destination->getSlug(),
                'exception' => $exception->getMessage(),
            ]);
        }

        // Jede Destination braucht ein lizenzfreies Titelbild: fehlt eines,
        // wird die Bildsuche (Wikimedia Commons) asynchron nachgezogen.
        // Best effort - ein fehlendes Bild laesst die Anreicherung nicht scheitern.
        if ($destination->getImageUrl() === null && $destination->getId() !== null) {
            try {
                $this->messageBus->dispatch(new FetchDestinationImagesMessage((int) $destination->getId()));
            } catch (\Throwable $exception) {
                $this->logger->warning('Dispatching destination image lookup failed (enrichment continues).', [
                    'slug' => $destination->getSlug(),
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        $run->setDetail($result);
        $run->markCompleted();
        $this->runRepository->save($run);

        // SR-4: Ranking erst nach dem Flush der Anreicherung auffrischen,
        // damit der Lauf selbst nicht blockiert wird.
        try {
            $this->rankingService->recomputeDestinationAndActivities(
                $destination,
                new \DateTimeImmutable('now', new \DateTimeZone('UTC')),
            );
        } catch (\Throwable $exception) {
            $this->logger->warning('Ranking recomputation after enrichment failed (non-blocking).', [
                'slug' => $destination->getSlug(),
                'exception' => $exception->getMessage(),
            ]);
        }
    }
    /**
     * Markiert den Lauf als failed, unabhaengig vom Zustand des EntityManagers.
     * Best effort: schlaegt auch die DBAL-Ebene fehl (z. B. Datenbank nicht
     * erreichbar), verdeckt das nie die Ursachenausnahme.
     */
    private function markRunFailed(GeoImportRun $run, string $error): void
    {
        try {
            $this->runRepository->save($run);
        } catch (\Throwable) {
            try {
                $this->connection->update('geo_import_run', [
                    'status' => GeoImportRun::STATUS_FAILED,
                    'error' => mb_substr($error, 0, 2000),
                    'finished_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s'),
                ], ['id' => $run->getId()]);
            } catch (\Throwable $updateException) {
                $this->logger->warning('GeoImportRun konnte nicht als failed markiert werden.', [
                    'runId' => $run->getId(),
                    'exception' => $updateException->getMessage(),
                ]);
            }
        }
    }
}