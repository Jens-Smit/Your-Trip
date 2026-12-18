<?php

declare(strict_types=1);

namespace App\Media;

use App\Entity\Destination;
use App\Media\Contract\DestinationImageGatewayInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Fills the destination image on demand (requirement 4): freely licensed
 * images from the configured gateway, stored together with attribution and
 * license. Failures never break the page - the card is rendered without
 * an image instead.
 */
final class DestinationImageService
{
    private const int TTL_DAYS = 30;
    private const int MAX_FETCHES_PER_REQUEST = 3;

    public function __construct(
        private readonly DestinationImageGatewayInterface $gateway,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @param list<Destination> $destinations
     */
    public function decorate(array $destinations): void
    {
        $fetches = 0;

        foreach ($destinations as $destination) {
            if ($fetches >= self::MAX_FETCHES_PER_REQUEST) {
                return;
            }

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

                continue;
            }

            ++$fetches;

            if ($image === null) {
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

    private function isFresh(Destination $destination): bool
    {
        if ($destination->getImageUrl() !== null) {
            $fetchedAt = $destination->getImageFetchedAt();

            if ($fetchedAt !== null) {
                $ageDays = (int) $fetchedAt->diff(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('%a');

                return $ageDays < self::TTL_DAYS;
            }

            return true;
        }

        $fetchedAt = $destination->getImageFetchedAt();

        if ($fetchedAt === null) {
            return false;
        }

        $ageDays = (int) $fetchedAt->diff(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('%a');

        return $ageDays < self::TTL_DAYS;
    }
}
