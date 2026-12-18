<?php

declare(strict_types=1);

namespace App\Media;

use App\Entity\Destination;
use App\Media\Contract\DestinationImageGatewayInterface;
use App\Message\FetchDestinationImagesMessage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Fills the destination image on demand (requirement 4): freely licensed
 * images from the configured gateway, stored together with attribution and
 * license. Lookups run off the critical rendering path via Messenger
 * (sync:// in tests); failures are negatively cached for one day and never
 * break the page.
 */
final class DestinationImageService
{
    private const int TTL_DAYS = 30;
    private const int MAX_DISPATCHES_PER_REQUEST = 3;

    public function __construct(
        private readonly DestinationImageGatewayInterface $gateway,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Dispatches image lookups for destinations whose image data is stale.
     * Rendering never waits for the gateway (sync transport in tests
     * processes the message inline, so images appear immediately there).
     *
     * @param list<Destination> $destinations
     */
    public function fetchAsync(array $destinations): void
    {
        $dispatches = 0;

        foreach ($destinations as $destination) {
            if ($dispatches >= self::MAX_DISPATCHES_PER_REQUEST) {
                return;
            }

            if ($this->isFresh($destination) || $destination->getId() === null) {
                continue;
            }

            $this->messageBus->dispatch(new FetchDestinationImagesMessage($destination->getId()));
            ++$dispatches;
        }
    }

    /**
     * Synchronous fetch + persist (worker side); must never throw - a
     * missing image is never an error state of the page.
     *
     * @param list<Destination> $destinations
     */
    public function decorate(array $destinations): void
    {
        foreach ($destinations as $destination) {
            if ($this->isFresh($destination)) {
                continue;
            }

            try {
                $image = $this->gateway->findImage($destination->getName(), $destination->getCountry());
            } catch (\Throwable $exception) {
                $this->logger->info('Destination image lookup failed (page continues without image).', [
                    'slug' => $destination->getSlug(),
                    'exception' => $exception->getMessage(),
                ]);

                $this->markFailedLookup($destination);

                continue;
            }

            if ($image === null) {
                $this->markFailedLookup($destination);

                continue;
            }

            $destination->setImage($image->url, $image->attribution, $image->license);
            $this->entityManager->persist($destination);
        }

        try {
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            // z. B. fehlende Migration: die Startseite laeuft ohne Bild weiter.
            $this->logger->info('Persisting destination image failed.', ['exception' => $exception->getMessage()]);
        }
    }

    /**
     * Negative cache: a failed or empty lookup is retried after one day,
     * not on every page view (prevents request storms against the gateway).
     */
    private function markFailedLookup(Destination $destination): void
    {
        // fetchedAt = now + fehlende Bild-URL = "frisch" fuer einen Tag;
        // danach greift isFresh() nicht mehr und der naechste Lookup laeuft.
        $destination->setImageFetchedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        try {
            $this->entityManager->persist($destination);
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $this->logger->info('Persisting image lookup failure failed.', ['exception' => $exception->getMessage()]);
        }
    }

    private function isFresh(Destination $destination): bool
    {
        $fetchedAt = $destination->getImageFetchedAt();

        if ($fetchedAt === null) {
            return false;
        }

        $ageDays = (int) $fetchedAt->diff(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('%a');

        if ($destination->getImageUrl() !== null) {
            return $ageDays < self::TTL_DAYS;
        }

        return $ageDays < 1;
    }
}
