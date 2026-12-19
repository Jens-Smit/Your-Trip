<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Message\EnrichDestinationMessage;
use App\Repository\ActivityRepository;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Tourism\AiActivitySeeder;
use App\Tourism\DestinationEnrichmentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class EnrichDestinationHandler
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationEnrichmentService $enrichmentService,
        private readonly GeoImportRunRepository $runRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly AiActivitySeeder $activitySeeder,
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
            $run->markFailed($exception->getMessage());
            $this->runRepository->save($run);
            $this->logger->error('Destination enrichment failed.', ['slug' => $destination->getSlug(), 'exception' => $exception->getMessage()]);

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

        $run->setDetail($result);
        $run->markCompleted();
        $this->runRepository->save($run);
    }
}
