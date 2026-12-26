<?php

declare(strict_types=1);

namespace App\Tourism;

use App\Entity\Activity;
use App\Entity\Accommodation;
use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Entity\Place;
use App\Exception\GeoImportException;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityRepository;
use App\Repository\DataSourceRepository;
use App\Repository\PlaceRepository;
use App\Repository\TransitStopRepository;
use App\Service\Affiliate\AccommodationOfferMatcher;
use App\Tourism\Contract\TourismDataGatewayInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Enriches a destination with tourist content on demand: sights (Places),
 * accommodations and activities are fetched from the tourism gateway,
 * stored idempotently (deduplicated by source and external identifier) and
 * matched with affiliate offers. A freshness window prevents unnecessary
 * API calls on repeated requests; manual records are never overwritten.
 * The freshness window is only started when the destination actually has
 * usable planning content (places or activities, M3), so empty runs are
 * retried instead of blocking further enrichments.
 */
final class DestinationEnrichmentService
{
    public function __construct(
        private readonly TourismDataGatewayInterface $gateway,
        private readonly PlaceRepository $placeRepository,
        private readonly AccommodationRepository $accommodationRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly TransitStopRepository $transitStopRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly AccommodationOfferMatcher $offerMatcher,
        private readonly EntityManagerInterface $entityManager,
        private readonly SluggerInterface $slugger,
        private readonly LoggerInterface $logger,
        #[Autowire(param: 'app.enrich.ttl_days')]
        private readonly int $ttlDays = 30,
        #[Autowire(param: 'app.enrich.max_items_per_type')]
        private readonly int $maxItemsPerType = 50,
    ) {
    }

    public function isFresh(Destination $destination): bool
    {
        $lastEnrichedAt = $destination->getLastEnrichedAt();
        if ($lastEnrichedAt === null) {
            return false;
        }

        $ageDays = (int) $lastEnrichedAt->diff(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('%a');

        return $ageDays < $this->ttlDays;
    }

    /**
     * @return array{
     *     places: int, accommodations: int, activities: int, offers: int, transit_stops: int, skipped: bool,
     *     found_pois: int, found_accommodations: int, found_activities: int, found_gastronomy: int, found_transit_stops: int,
     *     updated_places: int, updated_accommodations: int, updated_activities: int, updated_transit_stops: int,
     *     requests: int
     * }
     */
    public function enrich(Destination $destination, GeoImportRun $run, bool $force = false): array
    {
        if (!$force && $destination->getLastEnrichedAt() !== null) {
            $ageDays = (int) $destination->getLastEnrichedAt()->diff(new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('%a');
            if ($ageDays < $this->ttlDays) {
                $this->logger->info('Enrichment skipped: data is still fresh.', ['slug' => $destination->getSlug()]);

                return [
                'places' => 0, 'accommodations' => 0, 'activities' => 0, 'offers' => 0, 'transit_stops' => 0, 'skipped' => true,
                'found_pois' => 0, 'found_accommodations' => 0, 'found_activities' => 0, 'found_gastronomy' => 0, 'found_transit_stops' => 0,
                'updated_places' => 0, 'updated_accommodations' => 0, 'updated_activities' => 0, 'updated_transit_stops' => 0,
                'requests' => 0,
            ];
            }
        }

        $source = $this->dataSourceRepository->findOrCreate(DataSource::OPENSTREETMAP);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $counts = [
            'places' => 0, 'accommodations' => 0, 'activities' => 0, 'offers' => 0, 'transit_stops' => 0,
            'updated_places' => 0, 'updated_accommodations' => 0, 'updated_activities' => 0, 'updated_transit_stops' => 0,
        ];
        $found = ['pois' => 0, 'accommodations' => 0, 'activities' => 0, 'gastronomy' => 0, 'transit_stops' => 0];
        $requests = 0;

        if ($destination->getLatitude() === null || $destination->getLongitude() === null) {
            throw new GeoImportException(sprintf('Destination "%s" hat keine Koordinaten, Anreicherung nicht möglich.', $destination->getSlug()));
        }

        $takenSlugs = [];

        foreach ($this->gateway->findPointsOfInterest($destination, $this->maxItemsPerType) as $record) {
            ++$found['pois'];
            $this->upsertPlace($destination, $record, $source, $now, $counts, $run, $takenSlugs);
        }
        ++$requests;

        foreach ($this->gateway->findAccommodations($destination, $this->maxItemsPerType) as $record) {
            ++$found['accommodations'];
            $accommodation = $this->upsertAccommodation($destination, $record, $source, $now, $counts, $run);

            if ($accommodation !== null) {
                $offer = $this->offerMatcher->match($accommodation, $destination);
                if ($offer !== null) {
                    ++$counts['offers'];
                }
            }
        }
        ++$requests;

        foreach ($this->gateway->findActivities($destination, $this->maxItemsPerType) as $record) {
            ++$found['activities'];
            $this->upsertActivity($destination, $record, $source, $now, $counts, $run);
        }
        ++$requests;

        foreach ($this->gateway->findGastronomy($destination, $this->maxItemsPerType) as $record) {
            ++$found['gastronomy'];
            $this->upsertPlace($destination, $record, $source, $now, $counts, $run, $takenSlugs);
        }
        ++$requests;

        // RI-6: Haltestellen-Katalog (OSM/Overpass mit Photon-Fallback,
        // Anreicherungs-TTL wie oben, produktiv ein Tag). Keine Fahrplandaten.
        foreach ($this->gateway->findTransitStops($destination, $this->maxItemsPerType) as $record) {
            ++$found['transit_stops'];
            if ($this->upsertTransitStop($destination, $record, $source, $now, $counts)) {
                ++$counts['transit_stops'];
            }
        }
        ++$requests;

        // M3: only destinations with usable planning content count as fresh.
        // A run without any place or activity must be retried later (e.g. by
        // the scheduler backfill) instead of blocking for the whole TTL.
        // The content check runs after the flush so the records of this very
        // run are visible to the count queries.
        $source->markRun($now);
        $this->entityManager->flush();

        $hasUsableContent = $this->placeRepository->countForDestination($destination) > 0
            || $this->activityRepository->countForDestination($destination) > 0;

        if ($hasUsableContent) {
            $destination->setLastEnrichedAt($now);
        } else {
            $this->logger->warning('Enrichment yielded no usable places or activities; destination stays stale for the next run.', [
                'slug' => $destination->getSlug(),
            ]);
        }

        $this->entityManager->flush();

        return [
            'places' => $counts['places'],
            'accommodations' => $counts['accommodations'],
            'activities' => $counts['activities'],
            'offers' => $counts['offers'],
            'transit_stops' => $counts['transit_stops'],
            'skipped' => false,
            'found_pois' => $found['pois'],
            'found_accommodations' => $found['accommodations'],
            'found_activities' => $found['activities'],
            'found_gastronomy' => $found['gastronomy'],
            'found_transit_stops' => $found['transit_stops'],
            'updated_places' => $counts['updated_places'],
            'updated_accommodations' => $counts['updated_accommodations'],
            'updated_activities' => $counts['updated_activities'],
            'updated_transit_stops' => $counts['updated_transit_stops'],
            'requests' => $requests,
        ];
    }

    /**
     * @param array{places: int, accommodations: int, activities: int, offers: int, transit_stops: int, updated_places: int, updated_accommodations: int, updated_activities: int, updated_transit_stops: int} $counts
     */
    private function upsertTransitStop(
        Destination $destination,
        \App\Tourism\Dto\TransitStopRecord $record,
        DataSource $source,
        \DateTimeImmutable $now,
        array &$counts,
    ): bool {
        $stop = $this->transitStopRepository->findOneByDestinationAndExternalId($destination, $record->externalId);

        if ($stop === null) {
            $stop = new \App\Entity\TransitStop(
                $destination,
                $record->externalId,
                $record->name,
                $record->category,
                $record->latitude,
                $record->longitude,
            );
            $this->entityManager->persist($stop);
            $created = true;
        }

        $stop->setName($record->name);
        $stop->setCategory($record->category);
        $stop->setCoordinates($record->latitude, $record->longitude);
        $stop->setLines($record->lines);
        $stop->setDataSource($source);
        $stop->setLastSyncedAt($now);

        if ($created ?? false) {
            return true;
        }

        ++$counts['updated_transit_stops'];

        return false;
    }

    /**
     * @param array{places: int, accommodations: int, activities: int, offers: int, transit_stops: int, updated_places: int, updated_accommodations: int, updated_activities: int, updated_transit_stops: int} $counts
     * @param list<string> $takenSlugs Slugs, die in diesem Lauf bereits vergeben sind
     */
    private function upsertPlace(
        Destination $destination,
        \App\Tourism\Dto\PoiRecord $record,
        DataSource $source,
        \DateTimeImmutable $now,
        array &$counts,
        GeoImportRun $run,
        array &$takenSlugs,
    ): void {
        $existing = $this->placeRepository->findImported($destination, $source, $record->externalId);

        if ($existing !== null) {
            if ($existing->isManualOverride()) {
                return;
            }

            $this->applyPlaceRecord($existing, $record, $now);
            ++$counts['updated_places'];

            return;
        }

        $slug = $this->placeSlug($destination, $record->name, $takenSlugs);

        $place = new Place(
            $destination,
            $slug,
            $record->name,
            $record->category,
            $record->description ?? sprintf('Aus OpenStreetMap importierter Ort (ODbL). Details bitte vor Ort prüfen.'),
            $record->latitude,
            $record->longitude,
        );
        $this->applyPlaceRecord($place, $record, $now);
        $place->setExternalId($record->externalId);
        $place->setDataSource($source);
        $this->entityManager->persist($place);
        $takenSlugs[] = $slug;
        ++$counts['places'];
        $run->incrementPlaces();
    }

    /**
     * Stufe 1 (OSM-Volltags): uebernimmt alle von OSM gelieferten Detail-Tags
     * in die Place-Entity. Nur vorhandene Tags werden gesetzt; manuell
     * gepflegte Datensaetze erreicht diese Methode nie.
     */
    private function applyPlaceRecord(Place $place, \App\Tourism\Dto\PoiRecord $record, \DateTimeImmutable $now): void
    {
        $place->setLastSyncedAt($now);
        $place->setOpeningHours($record->openingHours);
        $place->setWebsite($record->website);
        $place->setPhone($record->phone);
        $place->setWikidataId($record->wikidataId);
        $place->setCuisine($record->cuisine);
        $place->setPriceLevel($record->priceLevel);

        if ($record->description !== null) {
            $place->setDescription($record->description);
        }

        if ($record->imageUrl !== null) {
            $place->setImage($record->imageUrl, 'OpenStreetMap-Mitwirkende, ODbL, https://www.openstreetmap.org/copyright', 'ODbL');
        }
    }

    /**
     * @param array{places: int, accommodations: int, activities: int, offers: int, transit_stops: int, updated_places: int, updated_accommodations: int, updated_activities: int, updated_transit_stops: int} $counts
     */
    private function upsertAccommodation(
        Destination $destination,
        \App\Tourism\Dto\AccommodationRecord $record,
        DataSource $source,
        \DateTimeImmutable $now,
        array &$counts,
        GeoImportRun $run,
    ): ?Accommodation {
        $existing = $this->accommodationRepository->findImported($destination, $source, $record->externalId);

        if ($existing !== null) {
            if ($existing->isManualOverride()) {
                return null;
            }

            $existing->setLastSyncedAt($now);
            ++$counts['updated_accommodations'];

            return $existing;
        }

        $accommodation = new Accommodation($destination, $record->name, $record->type, $record->latitude, $record->longitude, $record->externalId);
        $accommodation->setAddress($record->address);
        $accommodation->setDataSource($source);
        $accommodation->setLastSyncedAt($now);
        $this->entityManager->persist($accommodation);
        ++$counts['accommodations'];
        $run->incrementAccommodations();

        return $accommodation;
    }

    /**
     * @param array{places: int, accommodations: int, activities: int, offers: int, transit_stops: int, updated_places: int, updated_accommodations: int, updated_activities: int, updated_transit_stops: int} $counts
     */
    private function upsertActivity(
        Destination $destination,
        \App\Tourism\Dto\ActivityRecord $record,
        DataSource $source,
        \DateTimeImmutable $now,
        array &$counts,
        GeoImportRun $run,
    ): void {
        $existing = $this->activityRepository->findImported($destination, $source, $record->externalId);

        if ($existing !== null) {
            if ($existing->isManualOverride()) {
                return;
            }

            $this->applyActivityRecord($existing, $record, $now);
            ++$counts['updated_activities'];

            return;
        }

        $activity = new Activity($destination, $record->name, $record->category, $record->latitude, $record->longitude, $record->externalId);
        $this->applyActivityRecord($activity, $record, $now);
        $activity->setDataSource($source);
        $this->entityManager->persist($activity);
        ++$counts['activities'];
        $run->incrementActivities();
    }

    /**
     * Stufe 1 (OSM-Volltags): uebernimmt alle von OSM gelieferten Detail-Tags
     * in die Activity-Entity. Nur vorhandene Tags werden gesetzt; manuell
     * gepflegte Datensaetze erreicht diese Methode nie.
     */
    private function applyActivityRecord(Activity $activity, \App\Tourism\Dto\ActivityRecord $record, \DateTimeImmutable $now): void
    {
        $activity->setLastSyncedAt($now);
        $activity->setDescription($record->description);
        $activity->setOpeningHours($record->openingHours);
        $activity->setWebsite($record->website);
        $activity->setPhone($record->phone);
        $activity->setWikidataId($record->wikidataId);

        if ($record->imageUrl !== null) {
            $activity->setImage($record->imageUrl, 'OpenStreetMap-Mitwirkende, ODbL, https://www.openstreetmap.org/copyright', 'ODbL');
        }
    }

    /**
     * @param list<string> $takenSlugs Slugs, die in diesem Lauf bereits vergeben sind
     */
    private function placeSlug(Destination $destination, string $name, array $takenSlugs): string
    {
        $base = mb_substr($this->slugger->slug($name)->lower()->toString(), 0, 100);
        $candidate = $base;
        $suffix = 2;

        // Lauf-lokale Slugs zuerst pruefen: persistierte, aber noch nicht
        // geflushte Places desselben Laufs sieht findOneBy nicht. Bei
        // Name-Dubletten im OSM-Datensatz (z. B. mehrere gleichnamige
        // Spielplaetze) verstoesst der zweite Eintrag sonst gegen
        // place_slug_idx und bricht den gesamten Lauf.
        while (\in_array($candidate, $takenSlugs, true)
            || $this->placeRepository->findOneBy(['slug' => $candidate]) !== null) {
            $candidate = sprintf('%s-%d', $base, $suffix);
            ++$suffix;
        }

        return $candidate;
    }
}
