<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Message\EnrichDestinationMessage;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Tourism\DestinationEnrichmentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class EnrichDestinationHandler
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationEnrichmentService $enrichmentService,
        private readonly GeoImportRunRepository $runRepository,
        private readonly LoggerInterface $logger,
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
            $run->setDetail($result);
            $run->markCompleted();
            $this->runRepository->save($run);
        } catch (\Throwable $exception) {
            $run->markFailed($exception->getMessage());
            $this->runRepository->save($run);
            $this->logger->error('Destination enrichment failed.', ['slug' => $destination->getSlug(), 'exception' => $exception->getMessage()]);

            throw $exception;
        }
    }
}
