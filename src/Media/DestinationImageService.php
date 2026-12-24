<?php

declare(strict_types=1);

namespace App\Media;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\DestinationImage;
use App\Media\Contract\DestinationImageGatewayInterface;
use App\Media\Dto\LicensedImage;
use App\Message\FetchDestinationImagesMessage;
use App\Repository\DestinationImageRepository;
use App\Repository\PlaceRepository;
use App\Wiki\Contract\WikidataGatewayInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Fills the destination image on demand (requirement 4): freely licensed
 * images from the configured gateway, stored together with attribution and
 * license. Lookups run off the critical rendering path via Messenger
 * (sync:// in tests); failures are negatively cached with an escalating
 * retry window (1, 7, then 30 days) and never break the page.
 *
 * Manuell gepflegte Titelbilder (manualOverride, z. B. per Admin-MCP
 * gesetzt) ueberschreibt der automatische Backfill nie: Mit vorhandenem
 * Bild gilt die Destination als immer frisch. Nur resetImage leert das
 * Bild und startet die Kette erneut.
 *
 * Lookup chain (deterministic, text search only as last resort):
 * 1. Wikidata P18 file title of the flagship place (redaktionell
 *    gepflegtes Wahrzeichen der Destination, bevorzugt vor dem oft
 *    generischen Stadtbild; siehe PlaceRepository::findFlagshipForDestinationImage),
 * 2. Wikidata P18 file title of the linked entity (most precise source),
 * 3. Commons geo search around the destination coordinates,
 * 4. Commons category (e.g. from Wikidata P373),
 * 5. text search (previous behaviour).
 *
 * Found images are additionally persisted in the destination_image galerie
 * (main image mirrored onto destination.imageUrl).
 */
final class DestinationImageService
{
    private const int TTL_DAYS = 30;
    private const int MAX_DISPATCHES_PER_REQUEST = 3;
    /** Eskalierender Negativ-Cache: nach jedem Fehlschlag laenger warten. */
    private const array FAILURE_RETRY_DAYS = [1, 7, 30];

    public function __construct(
        private readonly DestinationImageGatewayInterface $gateway,
        private readonly EntityManagerInterface $entityManager,
        private readonly MessageBusInterface $messageBus,
        private readonly DestinationImageRepository $imageRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly WikidataGatewayInterface $wikidataGateway,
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
                $image = $this->findImage($destination);
            } catch (\Throwable $exception) {
                $this->logger->info('Destination image lookup failed (page continues without image).', [
                    'slug' => $destination->getSlug(),
                    'exception' => $exception->getMessage(),
                ]);
                $image = null;
            }

            if ($image === null) {
                $this->markFailedLookup($destination);

                continue;
            }

            $this->persistImage($destination, $image);
        }

        try {
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            // z. B. fehlende Migration: die Startseite läuft ohne Bild weiter.
            $this->logger->info('Persisting destination image failed.', ['exception' => $exception->getMessage()]);
        }
    }

    private function findImage(Destination $destination): ?LicensedImage
    {
        $image = $this->findFlagshipPlaceImage($destination);

        if ($image !== null) {
            return $image;
        }

        if ($destination->getImageFileTitle() !== null) {
            $image = $this->gateway->findImageByFileTitle($destination->getImageFileTitle());

            if ($image !== null) {
                return $image;
            }
        }

        if ($destination->getLatitude() !== null && $destination->getLongitude() !== null) {
            $image = $this->gateway->findImageByCoordinates($destination->getLatitude(), $destination->getLongitude());

            if ($image !== null) {
                return $image;
            }
        }

        if ($destination->getCommonsCategory() !== null) {
            $image = $this->gateway->findImageByCommonsCategory($destination->getCommonsCategory());

            if ($image !== null) {
                return $image;
            }
        }

        try {
            $image = $this->gateway->findImage($destination->getName(), $destination->getCountry());
        } catch (\Throwable $exception) {
            $this->logger->info('Destination image lookup failed (page continues without image).', [
                'slug' => $destination->getSlug(),
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }

        // Phase 5: Plausibilitaet fuer den letzten Fallback (Textsuche) -
        // Titel-lose Treffer (Test-Fakes) bleiben zulaessig, Titel-Treffer
        // muessen einen normalisierten Namens-Token teilen, sonst wird der
        // Fehltreffer verworfen und der Negativ-Cache uebernimmt.
        if ($image !== null && !$this->plausibleForDestination($image, $destination)) {
            $this->logger->info('Discarded implausible text-search image for destination.', [
                'slug' => $destination->getSlug(),
                'image_title' => $image->title,
            ]);

            return null;
        }

        return $image;
    }

    /**
     * Schritt 1 der Bildkette: P18-Motiv des Flagship-Places der
     * Destination (redaktionell gepflegtes Wahrzeichen mit Wikidata-ID,
     * siehe PlaceRepository::findFlagshipForDestinationImage). Ohne
     * Treffer laeuft die Kette mit dem Stadtbild weiter; ein Fehler hier
     * bricht den Lauf nie.
     */
    private function findFlagshipPlaceImage(Destination $destination): ?LicensedImage
    {
        $flagship = $this->placeRepository->findFlagshipForDestinationImage($destination);

        if ($flagship === null) {
            return null;
        }

        $qid = $flagship->getWikidataId();

        if ($qid === null) {
            return null;
        }

        try {
            $facts = $this->wikidataGateway->findFacts($qid);
        } catch (\Throwable $exception) {
            $this->logger->info('Flagship place Wikidata lookup failed (image chain continues).', [
                'slug' => $destination->getSlug(),
                'place' => $flagship->getName(),
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }

        if ($facts === null || $facts->imageFileTitle === null) {
            return null;
        }

        $image = $this->gateway->findImageByFileTitle($facts->imageFileTitle);

        if ($image !== null) {
            $this->logger->info('Destination image taken from flagship place.', [
                'slug' => $destination->getSlug(),
                'place' => $flagship->getName(),
            ]);
        }

        return $image;
    }

    private function plausibleForDestination(LicensedImage $image, Destination $destination): bool
    {
        if ($image->title === null || trim($image->title) === '') {
            return true;
        }

        $destinationTokens = $this->nameTokens($destination->getName());
        $titleTokens = $this->nameTokens($image->title);

        foreach ($destinationTokens as $token) {
            if (\in_array($token, $titleTokens, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function nameTokens(string $value): array
    {
        $normalized = mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value);
        $tokens = array_values(array_unique(array_filter(explode(' ', trim($normalized)), static fn (string $token): bool => $token !== '')));
        $stopWords = ['file', 'jpg', 'jpeg', 'png', 'the', 'der', 'die', 'das', 'von', 'und'];

        return array_values(array_filter($tokens, static fn (string $token): bool => !\in_array($token, $stopWords, true) && mb_strlen($token) > 2));
    }

    private function persistImage(Destination $destination, LicensedImage $image): void
    {
        $destination->setImage($image->url, $image->attribution, $image->license);
        $destination->setImageLookupAttempts(0);

        $existing = $this->imageRepository->findOneByUrl($destination, $image->url);

        if ($existing === null) {
            $existing = new DestinationImage(
                $destination,
                $image->url,
                $image->attribution,
                $image->license,
                DataSource::WIKIMEDIA_COMMONS,
                true,
            );
            $existing->markFetched(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
            $this->entityManager->persist($existing);
        }

        $this->entityManager->persist($destination);
    }

    /**
     * Negative cache: a failed or empty lookup is retried after an
     * escalating window (1, 7, then 30 days), not on every page view
     * (prevents request storms against the gateway).
     */
    private function markFailedLookup(Destination $destination): void
    {
        // fetchedAt = now + fehlende Bild-URL = "frisch" fuer das naechste
        // Fenster; danach greift isFresh() nicht mehr und der Lookup laeuft.
        $destination->setImageFetchedAt(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $destination->setImageLookupAttempts($destination->getImageLookupAttempts() + 1);

        try {
            $this->entityManager->persist($destination);
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $this->logger->info('Persisting image lookup failure failed.', ['exception' => $exception->getMessage()]);
        }
    }

    private function isFresh(Destination $destination): bool
    {
        // Manuell gepflegte Titelbilder (Admin-MCP/Admin-UI) ueberschreibt
        // der automatische Backfill nie: Mit vorhandenem Bild gilt die
        // Destination als immer frisch; resetImage startet die Kette neu.
        if ($destination->isManualOverride() && $destination->getImageUrl() !== null) {
            return true;
        }

        $fetchedAt = $destination->getImageFetchedAt();

        if ($fetchedAt === null) {
            return false;
        }

        $ageDays = (int) $fetchedAt->diff(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('%a');

        if ($destination->getImageUrl() !== null) {
            return $ageDays < self::TTL_DAYS;
        }

        $attemptIndex = min($destination->getImageLookupAttempts() - 1, count(self::FAILURE_RETRY_DAYS) - 1);

        if ($attemptIndex < 0) {
            return false;
        }

        return $ageDays < self::FAILURE_RETRY_DAYS[$attemptIndex];
    }
}
