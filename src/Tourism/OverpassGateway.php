<?php

declare(strict_types=1);

namespace App\Tourism;

use App\Entity\Destination;
use App\Exception\GeoImportException;
use App\Tourism\Contract\TourismDataGatewayInterface;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use App\Tourism\Dto\TransitStopRecord;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adapter for the OpenStreetMap Overpass API. OSM data is licensed under
 * the Open Database License (ODbL); attribution is stored via the
 * DataSource entity. Only facts recorded in OSM are imported: no opening
 * hours, prices or availabilities are invented.
 */
final class OverpassGateway implements TourismDataGatewayInterface
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'OVERPASS_ENDPOINT')]
        private readonly string $endpoint = 'https://overpass-api.de/api/interpreter',
        #[Autowire(param: 'app.overpass.min_request_interval_ms')]
        private readonly int $minRequestIntervalMs = 2000,
        #[Autowire(param: 'app.enrich.search_radius_meters')]
        private readonly int $searchRadiusMeters = 15000,
        #[Autowire(service: 'limiter.overpass_hourly_limiter')]
        private readonly ?RateLimiterFactory $hourlyLimiter = null,
    ) {
    }

    /** @return list<PoiRecord> */
    public function findPointsOfInterest(Destination $destination, int $limit): array
    {
        $filters = [$this->tagFilter('tourism', array_keys(OsmCategoryCatalog::POI_TAGS))];
        foreach (OsmCategoryCatalog::POI_EXTRA_TAGS as $key => $values) {
            $filters[] = $this->tagFilter($key, array_keys($values));
        }

        $elements = $this->query($destination, $filters);

        $records = [];
        foreach ($elements as $element) {
            $category = $this->poiCategory($element);
            if ($category === null) {
                continue;
            }

            $record = $this->poiRecord($element, $category);
            if ($record !== null) {
                $records[] = $record;
                if (count($records) >= $limit) {
                    break;
                }
            }
        }

        return $records;
    }

    /** @return list<AccommodationRecord> */
    public function findAccommodations(Destination $destination, int $limit): array
    {
        $elements = $this->query($destination, [$this->tagFilter('tourism', array_keys(OsmCategoryCatalog::ACCOMMODATION_TAGS))]);

        $records = [];
        foreach ($elements as $element) {
            $value = $this->tags($element)['tourism'] ?? null;
            if (!is_string($value) || !isset(OsmCategoryCatalog::ACCOMMODATION_TAGS[$value])) {
                continue;
            }

            $record = $this->accommodationRecord($element, OsmCategoryCatalog::ACCOMMODATION_TAGS[$value]);
            if ($record !== null) {
                $records[] = $record;
                if (count($records) >= $limit) {
                    break;
                }
            }
        }

        return $records;
    }

    /** @return list<ActivityRecord> */
    public function findActivities(Destination $destination, int $limit): array
    {
        $filters = [$this->tagFilter('leisure', array_keys(OsmCategoryCatalog::ACTIVITY_TAGS))];
        foreach (OsmCategoryCatalog::ACTIVITY_EXTRA_TAGS as $key => $values) {
            $filters[] = $this->tagFilter($key, array_keys($values));
        }

        $elements = $this->query($destination, $filters);

        $records = [];
        foreach ($elements as $element) {
            $category = $this->activityCategory($element);
            if ($category === null) {
                continue;
            }

            $coordinates = $this->coordinates($element);
            $name = trim($this->stringVal($this->tags($element)['name'] ?? ''));
            if ($name === '' || $coordinates === null) {
                continue;
            }

            $records[] = $this->activityRecord($element, $name, $category, $coordinates);

            if (count($records) >= $limit) {
                break;
            }
        }

        return $records;
    }

    /**
     * Stufe 1 (OSM-Volltags): activity record mit allen von OSM gelieferten
     * Detail-Tags. Es werden nur tatsaechlich vorhandene Tags uebernommen.
     *
     * @param array<string, mixed> $element
     * @param array{float, float} $coordinates
     */
    private function activityRecord(array $element, string $name, string $category, array $coordinates): ActivityRecord
    {
        $tags = $this->tags($element);

        return new ActivityRecord(
            $this->externalId($element),
            $name,
            $category,
            $coordinates[0],
            $coordinates[1],
            $this->nullableTag($tags, 'description'),
            $this->nullableTag($tags, 'opening_hours'),
            $this->nullableTag($tags, 'website', 'contact:website'),
            $this->nullableTag($tags, 'phone', 'contact:phone'),
            $this->wikidataId($tags),
            $this->nullableTag($tags, 'image'),
            $this->nullableTag($tags, 'sport'),
            $this->nullableTag($tags, 'fee'),
            $this->priceLevel($tags),
        );
    }

    /** @return list<PoiRecord> */
    public function findGastronomy(Destination $destination, int $limit): array
    {
        $elements = $this->query($destination, [$this->tagFilter('amenity', array_keys(GastronomyCategories::AMENITY_MAP))]);

        $records = [];
        foreach ($elements as $element) {
            $value = $this->tags($element)['amenity'] ?? null;
            if (!is_string($value) || !isset(GastronomyCategories::AMENITY_MAP[$value])) {
                continue;
            }

            $record = $this->poiRecord($element, GastronomyCategories::AMENITY_MAP[$value]);
            if ($record !== null) {
                $records[] = $record;
                if (count($records) >= $limit) {
                    break;
                }
            }
        }

        return $records;
    }

    /** @return list<TransitStopRecord> */
    public function findTransitStops(Destination $destination, int $limit): array
    {
        $filters = [];
        foreach (TransitCategories::TAG_MAP as $key => $values) {
            $filters[] = $this->tagFilter($key, array_keys($values));
        }

        $elements = $this->query($destination, $filters);

        $records = [];
        $seen = [];
        foreach ($elements as $element) {
            $tags = $this->tags($element);
            $category = null;
            foreach (TransitCategories::TAG_MAP as $key => $values) {
                $value = $this->stringVal($tags[$key] ?? '');
                if ($value !== '' && isset($values[$value])) {
                    $category = $values[$value];
                    break;
                }
            }

            if ($category === null) {
                continue;
            }

            $coordinates = $this->coordinates($element);
            $name = trim($this->stringVal($tags['name'] ?? ''));
            if ($name === '' || $coordinates === null) {
                continue;
            }

            $externalId = $this->externalId($element);
            if (isset($seen[$externalId])) {
                continue;
            }

            $seen[$externalId] = true;

            // Linieninfos nur, wenn OSM sie am Objekt selbst liefert (z. B. ref).
            $ref = trim($this->stringVal($tags['ref'] ?? ''));

            $records[] = new TransitStopRecord(
                $externalId,
                $name,
                $category,
                $coordinates[0],
                $coordinates[1],
                $ref !== '' ? $ref : null,
            );

            if (count($records) >= $limit) {
                break;
            }
        }

        return $records;
    }

    /**
     * @param list<string> $filters
     *
     * @return list<array<string, mixed>>
     */
    private function query(Destination $destination, array $filters): array
    {
        $latitude = $destination->getLatitude();
        $longitude = $destination->getLongitude();

        if ($latitude === null || $longitude === null) {
            $this->logger->info('Skipping Overpass query: destination has no coordinates.', ['slug' => $destination->getSlug()]);

            return [];
        }

        $statements = '';
        foreach ($filters as $filter) {
            $statements .= sprintf('nwr[%s](around:%d,%.6f,%.6f);', $filter, $this->searchRadiusMeters, $latitude, $longitude);
        }

        $query = sprintf('[out:json][timeout:60];(%s);out center %d;', $statements, 200);

        $this->enforceHourlyBudget();

        if ($this->minRequestIntervalMs > 0) {
            usleep($this->minRequestIntervalMs * 1000);
        }

        try {
            $response = $this->httpClient->request('POST', $this->endpoint, [
                'body' => ['data' => $query],
                'timeout' => 60,
                'headers' => [
                    'Accept' => 'application/json',
                    'User-Agent' => 'YourTrip/1.0 (https://your-trip.eu)',
                ],
            ]);
            $statusCode = $response->getStatusCode();
            $raw = $response->getContent(throw: false);
        } catch (TransportExceptionInterface $exception) {
            throw new GeoImportException('Overpass-API nicht erreichbar.', 0, $exception);
        }

        if ($statusCode >= 400) {
            throw new GeoImportException(sprintf('Overpass-API Fehler: HTTP %d.', $statusCode));
        }

        try {
            $decoded = json_decode((string) $raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new GeoImportException('Ungültige Antwort der Overpass-API.', 0, $exception);
        }

        $elements = is_array($decoded) ? ($decoded['elements'] ?? null) : null;

        if (is_array($elements)) {
            /** @var list<array<string, mixed>> $elements */
            return $elements;
        }

        throw new GeoImportException('Unerwartete Antwort der Overpass-API.');
    }

    /**
     * Geteiltes Stundenbudget ueber alle Worker und Prozesse, damit mehrere
     * Messenger-Worker die oeffentlichen Overpass-Endpunkte nicht durch
     * parallele Abfragestuerme ueberlasten (P1 Overpass-Last).
     */
    private function enforceHourlyBudget(): void
    {
        if ($this->hourlyLimiter === null) {
            return;
        }

        $limit = $this->hourlyLimiter->create()->consume();
        if ($limit->isAccepted()) {
            return;
        }

        $this->logger->warning('Overpass hourly request budget exhausted; pausing until the next window.');

        throw GeoImportException::providerStatus(
            'overpass',
            GeoImportException::CODE_HOURLY_LIMIT,
            'Das konfigurierte Overpass-Stundenlimit wurde erreicht; die Anreicherung pausiert bis zum naechsten Stundenfenster.',
        );
    }

    /**
     * @param list<string> $values
     */
    private function tagFilter(string $key, array $values): string
    {
        return sprintf('%s~"^(%s)$"', $key, implode('|', $values));
    }

    /**
     * @param array<string, mixed> $element
     *
     * @return array<string, mixed>
     */
    private function tags(array $element): array
    {
        $tags = $element['tags'] ?? [];

        return is_array($tags) ? $tags : [];
    }

    private function stringVal(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function floatVal(mixed $value): float
    {
        if (is_float($value) || is_int($value) || (is_string($value) && $value !== '')) {
            return (float) $value;
        }

        return 0.0;
    }

    /**
     * @param array<string, mixed> $element
     */
    private function externalId(array $element): string
    {
        $type = $this->stringVal($element['type'] ?? 'n');
        $id = $element['id'] ?? '';

        return sprintf('%s/%s', $type !== '' ? $type : 'n', is_int($id) ? (string) $id : $this->stringVal($id));
    }

    /**
     * @param array<string, mixed> $element
     */
    private function activityCategory(array $element): ?string
    {
        $tags = $this->tags($element);
        $leisure = $tags['leisure'] ?? null;
        if (is_string($leisure) && isset(OsmCategoryCatalog::ACTIVITY_TAGS[$leisure])) {
            return OsmCategoryCatalog::ACTIVITY_TAGS[$leisure];
        }

        foreach (OsmCategoryCatalog::ACTIVITY_EXTRA_TAGS as $key => $values) {
            $value = $tags[$key] ?? null;
            if (is_string($value) && isset($values[$value])) {
                return $values[$value];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $element
     */
    private function poiCategory(array $element): ?string
    {
        $tags = $this->tags($element);
        $tourism = $tags['tourism'] ?? null;
        if (is_string($tourism) && isset(OsmCategoryCatalog::POI_TAGS[$tourism])) {
            return OsmCategoryCatalog::POI_TAGS[$tourism];
        }

        foreach (OsmCategoryCatalog::POI_EXTRA_TAGS as $key => $values) {
            $value = $tags[$key] ?? null;
            if (is_string($value) && isset($values[$value])) {
                return $values[$value];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $element
     */
    private function poiRecord(array $element, string $category): ?PoiRecord
    {
        $coordinates = $this->coordinates($element);
        $tags = $this->tags($element);
        $name = trim($this->stringVal($tags['name'] ?? ''));
        if ($name === '' || $coordinates === null) {
            return null;
        }

        return new PoiRecord(
            $this->externalId($element),
            $name,
            $category,
            $coordinates[0],
            $coordinates[1],
            $this->nullableTag($tags, 'description'),
            $this->nullableTag($tags, 'opening_hours'),
            $this->nullableTag($tags, 'website', 'contact:website'),
            $this->nullableTag($tags, 'phone', 'contact:phone'),
            $this->wikidataId($tags),
            $this->nullableTag($tags, 'image'),
            $this->nullableTag($tags, 'cuisine'),
            $this->nullableTag($tags, 'fee'),
            $this->priceLevel($tags),
        );
    }

    /**
     * @param array<string, mixed> $element
     */
    private function accommodationRecord(array $element, string $type): ?AccommodationRecord
    {
        $coordinates = $this->coordinates($element);
        $tags = $this->tags($element);
        $name = trim($this->stringVal($tags['name'] ?? ''));
        if ($name === '' || $coordinates === null) {
            return null;
        }

        $addressParts = array_filter([
            $this->stringVal($tags['addr:street'] ?? ''),
            $this->stringVal($tags['addr:housenumber'] ?? ''),
            $this->stringVal($tags['addr:postcode'] ?? ''),
            $this->stringVal($tags['addr:city'] ?? ''),
        ], static fn (string $part): bool => $part !== '');
        $address = $addressParts === [] ? null : implode(' ', $addressParts);

        return new AccommodationRecord(
            $this->externalId($element),
            $name,
            $type,
            $coordinates[0],
            $coordinates[1],
            $address,
            $this->nullableTag($tags, 'phone', 'contact:phone'),
            $this->nullableTag($tags, 'website', 'contact:website'),
            $this->nullableTag($tags, 'opening_hours'),
            $this->wikidataId($tags),
        );
    }

    /**
     * Stufe 1 (OSM-Volltags): liefert den ersten vorhandenen Tag der Liste
     * als getrimmten String oder null. Kein Tag, kein Wert.
     *
     * @param array<string, mixed> $tags
     */
    private function nullableTag(array $tags, string ...$keys): ?string
    {
        foreach ($keys as $key) {
            $value = trim($this->stringVal($tags[$key] ?? ''));

            if ($value !== '') {
                return mb_substr($value, 0, 500);
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $tags
     */
    private function wikidataId(array $tags): ?string
    {
        $value = $this->nullableTag($tags, 'wikidata');

        if ($value !== null && preg_match('/^Q\d+$/', $value) !== 1) {
            return null;
        }

        return $value;
    }

    /**
     * Preisniveau aus den OSM-Tags fee/charge: nur die von OSM gelieferte
     * Aussage wird uebersetzt, nichts wird geschaetzt.
     *
     * @param array<string, mixed> $tags
     */
    private function priceLevel(array $tags): ?string
    {
        $fee = $this->nullableTag($tags, 'fee');
        $charge = $this->nullableTag($tags, 'charge');

        if ($fee === 'yes' && $charge === null) {
            return 'kostenpflichtig';
        }

        if ($fee === 'yes' && $charge !== null) {
            return sprintf('kostenpflichtig (%s)', $charge);
        }

        return match ($fee) {
            'no' => 'kostenlos',
            'donation' => 'Spende erbeten',
            default => null,
        };
    }

    /**
     * @param array<string, mixed> $element
     *
     * @return array{float, float}|null
     */
    private function coordinates(array $element): ?array
    {
        if (isset($element['lat'], $element['lon'])) {
            return [$this->floatVal($element['lat']), $this->floatVal($element['lon'])];
        }

        $center = $element['center'] ?? null;
        if (is_array($center) && isset($center['lat'], $center['lon'])) {
            return [$this->floatVal($center['lat']), $this->floatVal($center['lon'])];
        }

        return null;
    }
}
