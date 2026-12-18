<?php

declare(strict_types=1);

namespace App\Geo;

use App\Geo\Contract\GeoDataGatewayInterface;
use App\Entity\Destination;
use App\Message\EnrichDestinationMessage;
use App\Repository\DestinationRepository;
use App\Tourism\DestinationEnrichmentService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Resolves a user-provided destination query (e.g. "Luebeck") to a
 * destination. Existing destinations are reused; unknown places are
 * looked up in the geographic data source, created on the fly and
 * enriched asynchronously, so trip planning works without any manual data
 * maintenance. Planning itself never waits for the enrichment to finish.
 */
final class DestinationResolver
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly GeoDataGatewayInterface $gateway,
        private readonly GeoImportService $importService,
        private readonly DestinationEnrichmentService $enrichmentService,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Returns the destination for the given query, creating and enriching
     * it on demand. Returns null when no match can be found.
     */
    public function resolve(string $query): ?Destination
    {
        $query = trim($query);
        if ($query === '') {
            return null;
        }

        $existing = $this->destinationRepository->searchByName($query);
        if ($existing !== []) {
            $destination = $existing[0];
            $this->dispatchEnrichmentIfStale($destination);

            return $destination;
        }

        $city = $this->gateway->findCityByName($query);
        if ($city === null || $city->name === '') {
            $this->logger->info('Destination query could not be resolved.', ['query' => $query]);

            return null;
        }

        $known = $city->geonamesId !== null && $city->geonamesId > 0
            ? $this->destinationRepository->findOneByGeonamesId($city->geonamesId)
            : null;
        if ($known !== null) {
            $this->dispatchEnrichmentIfStale($known);

            return $known;
        }

        $destination = $this->importService->importCity($city);
        $this->dispatchEnrichmentIfStale($destination);

        return $destination;
    }

    /**
     * Dispatches an asynchronous enrichment for the destination when its
     * tourist data is stale or missing, so browsing a destination keeps its
     * activities up to date without manual maintenance.
     */
    public function ensureEnrichment(Destination $destination): void
    {
        $this->dispatchEnrichmentIfStale($destination);
    }

    private function dispatchEnrichmentIfStale(Destination $destination): void
    {
        if ($destination->getId() === null
            || $destination->getLatitude() === null
            || $destination->getLongitude() === null
            || $this->enrichmentService->isFresh($destination)) {
            return;
        }

        try {
            $this->messageBus->dispatch(new EnrichDestinationMessage((int) $destination->getId()));
        } catch (\Throwable $exception) {
            $this->logger->info('Enrichment dispatch skipped after failure.', ['slug' => $destination->getSlug(), 'exception' => $exception->getMessage()]);
        }
    }
}
