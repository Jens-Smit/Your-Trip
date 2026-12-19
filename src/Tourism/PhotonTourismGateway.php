<?php

declare(strict_types=1);

namespace App\Tourism;

use App\Entity\Destination;
use App\Exception\GeoImportException;
use App\Photon\PhotonHttpClient;
use App\Tourism\Contract\TourismDataGatewayInterface;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use App\Tourism\Dto\TransitStopRecord;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class PhotonTourismGateway implements TourismDataGatewayInterface
{
    private const int MAX_RESULTS = 50;

    public function __construct(
        private readonly PhotonHttpClient $client,
        #[Autowire(param: 'app.enrich.search_radius_meters')]
        private readonly int $searchRadiusMeters = 15000,
    ) {
    }

    /** @return list<PoiRecord> */
    public function findPointsOfInterest(Destination $destination, int $limit): array
    {
        $filters = $this->tagFilters('tourism', OsmCategoryCatalog::POI_TAGS);
        foreach (OsmCategoryCatalog::POI_EXTRA_TAGS as $key => $values) {
            $filters = array_merge($filters, $this->tagFilters($key, $values));
        }

        $records = [];
        $seen = [];
        foreach ($this->query($destination, $limit, $filters) as $feature) {
            $properties = $this->properties($feature);
            $category = $this->poiCategory($properties);
            if ($category === null) {
                continue;
            }

            $record = $this->poiRecord($feature, $properties, $category);
            if ($record === null || isset($seen[$record->externalId])) {
                continue;
            }

            $seen[$record->externalId] = true;
            $records[] = $record;
            if (count($records) >= $limit) {
                break;
            }
        }

        return $records;
    }

    /** @return list<AccommodationRecord> */
    public function findAccommodations(Destination $destination, int $limit): array
    {
        $records = [];
        $seen = [];
        $filters = $this->tagFilters('tourism', OsmCategoryCatalog::ACCOMMODATION_TAGS);
        foreach ($this->query($destination, $limit, $filters) as $feature) {
            $properties = $this->properties($feature);
            $value = $this->stringVal($properties['osm_value'] ?? '');
            if ($this->stringVal($properties['osm_key'] ?? '') !== 'tourism' || !isset(OsmCategoryCatalog::ACCOMMODATION_TAGS[$value])) {
                continue;
            }

            $record = $this->accommodationRecord($feature, $properties, OsmCategoryCatalog::ACCOMMODATION_TAGS[$value]);
            if ($record === null || isset($seen[$record->externalId])) {
                continue;
            }

            $seen[$record->externalId] = true;
            $records[] = $record;
            if (count($records) >= $limit) {
                break;
            }
        }

        return $records;
    }

    /** @return list<ActivityRecord> */
    public function findActivities(Destination $destination, int $limit): array
    {
        $records = [];
        $seen = [];
        $filters = $this->tagFilters('leisure', OsmCategoryCatalog::ACTIVITY_TAGS);
        foreach (OsmCategoryCatalog::ACTIVITY_EXTRA_TAGS as $key => $values) {
            $filters = array_merge($filters, $this->tagFilters($key, $values));
        }

        foreach ($this->query($destination, $limit, $filters) as $feature) {
            $properties = $this->properties($feature);
            $category = $this->activityCategory($properties);
            if ($category === null) {
                continue;
            }

            $record = $this->activityRecord($feature, $properties, $category);
            if ($record === null || isset($seen[$record->externalId])) {
                continue;
            }

            $seen[$record->externalId] = true;
            $records[] = $record;
            if (count($records) >= $limit) {
                break;
            }
        }

        return $records;
    }

    /** @return list<PoiRecord> */
    public function findGastronomy(Destination $destination, int $limit): array
    {
        $records = [];
        $seen = [];
        $filters = $this->tagFilters('amenity', GastronomyCategories::AMENITY_MAP);
        foreach ($this->query($destination, $limit, $filters) as $feature) {
            $properties = $this->properties($feature);
            $value = $this->stringVal($properties['osm_value'] ?? '');
            if ($this->stringVal($properties['osm_key'] ?? '') !== 'amenity' || !isset(GastronomyCategories::AMENITY_MAP[$value])) {
                continue;
            }

            $record = $this->poiRecord($feature, $properties, GastronomyCategories::AMENITY_MAP[$value]);
            if ($record === null || isset($seen[$record->externalId])) {
                continue;
            }

            $seen[$record->externalId] = true;
            $records[] = $record;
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
    /** @return list<TransitStopRecord> */
    public function findTransitStops(Destination $destination, int $limit): array
    {
        /** @var list<string> $filters */
        $filters = [];
        foreach (TransitCategories::TAG_MAP as $key => $values) {
            foreach (array_keys($values) as $value) {
                $filters[] = $key.':'.$value;
            }
        }

        $records = [];
        $seen = [];
        foreach ($this->query($destination, $limit, $filters) as $feature) {
            $properties = $this->properties($feature);
            $category = TransitCategories::categoryFor(
                $this->stringVal($properties['osm_key'] ?? ''),
                $this->stringVal($properties['osm_value'] ?? ''),
            );
            if ($category === null) {
                continue;
            }

            $geometry = is_array($feature['geometry'] ?? null) ? $feature['geometry'] : null;
            $coordinates = is_array($geometry['coordinates'] ?? null) ? $geometry['coordinates'] : null;
            if (!is_array($coordinates) || count($coordinates) < 2 || !is_numeric($coordinates[0]) || !is_numeric($coordinates[1])) {
                continue;
            }

            $name = trim($this->stringVal($properties['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $osmId = $this->stringVal($properties['osm_id'] ?? '');
            $osmType = $this->stringVal($properties['osm_type'] ?? '');
            $externalId = $osmType !== '' && $osmId !== '' ? $osmType.'/'.$osmId : null;
            if ($externalId === null || isset($seen[$externalId])) {
                continue;
            }

            $seen[$externalId] = true;
            $records[] = new TransitStopRecord($externalId, $name, $category, (float) $coordinates[1], (float) $coordinates[0]);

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
    private function query(Destination $destination, int $limit, array $filters): array
    {
        $latitude = $destination->getLatitude();
        $longitude = $destination->getLongitude();
        if ($limit <= 0 || $latitude === null || $longitude === null) {
            return [];
        }

        $body = $this->client->get('/reverse', [
            'lon' => $longitude,
            'lat' => $latitude,
            'radius' => max(1, $this->searchRadiusMeters),
            'limit' => min(self::MAX_RESULTS, max(1, $limit)),
            'osm_tag' => $filters,
        ]);

        $features = $body['features'] ?? null;
        if (!is_array($features)) {
            throw new GeoImportException('Unerwartete Antwort der Photon-API.');
        }

        $result = [];
        foreach ($features as $feature) {
            if (is_array($feature)) {
                $result[] = $feature;
            }
        }

        /** @var list<array<string, mixed>> $result */
        return $result;
    }

    /**
     * @param array<string, string> $map
     *
     * @return list<string>
     */
    private function tagFilters(string $key, array $map): array
    {
        $filters = [];
        foreach ($map as $value => $_category) {
            $filters[] = $key . ':' . $value;
        }

        return $filters;
    }

    /**
     * @param array<string, mixed> $feature
     *
     * @return array<string, mixed>
     */
    private function properties(array $feature): array
    {
        $properties = $feature['properties'] ?? null;
        if (!is_array($properties)) {
            return [];
        }

        /** @var array<string, mixed> $properties */
        return $properties;
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function poiCategory(array $properties): ?string
    {
        $key = $this->stringVal($properties['osm_key'] ?? '');
        $value = $this->stringVal($properties['osm_value'] ?? '');
        if ($key === 'tourism' && isset(OsmCategoryCatalog::POI_TAGS[$value])) {
            return OsmCategoryCatalog::POI_TAGS[$value];
        }

        foreach (OsmCategoryCatalog::POI_EXTRA_TAGS as $extraKey => $values) {
            if ($key === $extraKey && isset($values[$value])) {
                return $values[$value];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function activityCategory(array $properties): ?string
    {
        $key = $this->stringVal($properties['osm_key'] ?? '');
        $value = $this->stringVal($properties['osm_value'] ?? '');
        if ($key === 'leisure' && isset(OsmCategoryCatalog::ACTIVITY_TAGS[$value])) {
            return OsmCategoryCatalog::ACTIVITY_TAGS[$value];
        }

        foreach (OsmCategoryCatalog::ACTIVITY_EXTRA_TAGS as $extraKey => $values) {
            if ($key === $extraKey && isset($values[$value])) {
                return $values[$value];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $feature
     * @param array<string, mixed> $properties
     */
    private function poiRecord(array $feature, array $properties, string $category): ?PoiRecord
    {
        $coordinates = $this->coordinates($feature);
        $name = trim($this->stringVal($properties['name'] ?? ''));
        $externalId = $this->externalId($properties);
        if ($name === '' || $coordinates === null || $externalId === null) {
            return null;
        }

        return new PoiRecord($externalId, $name, $category, $coordinates[0], $coordinates[1]);
    }

    /**
     * @param array<string, mixed> $feature
     * @param array<string, mixed> $properties
     */
    private function accommodationRecord(array $feature, array $properties, string $type): ?AccommodationRecord
    {
        $coordinates = $this->coordinates($feature);
        $name = trim($this->stringVal($properties['name'] ?? ''));
        $externalId = $this->externalId($properties);
        if ($name === '' || $coordinates === null || $externalId === null) {
            return null;
        }

        $addressParts = array_filter([
            $this->stringVal($properties['street'] ?? ''),
            $this->stringVal($properties['housenumber'] ?? ''),
            $this->stringVal($properties['postcode'] ?? ''),
            $this->stringVal($properties['city'] ?? ''),
        ], static fn (string $part): bool => $part !== '');

        return new AccommodationRecord(
            $externalId,
            $name,
            $type,
            $coordinates[0],
            $coordinates[1],
            $addressParts === [] ? null : implode(' ', $addressParts),
        );
    }

    /**
     * @param array<string, mixed> $feature
     * @param array<string, mixed> $properties
     */
    private function activityRecord(array $feature, array $properties, string $category): ?ActivityRecord
    {
        $coordinates = $this->coordinates($feature);
        $name = trim($this->stringVal($properties['name'] ?? ''));
        $externalId = $this->externalId($properties);
        if ($name === '' || $coordinates === null || $externalId === null) {
            return null;
        }

        return new ActivityRecord($externalId, $name, $category, $coordinates[0], $coordinates[1]);
    }

    /**
     * @param array<string, mixed> $feature
     *
     * @return array{float, float}|null
     */
    private function coordinates(array $feature): ?array
    {
        $geometry = $feature['geometry'] ?? null;
        $coordinates = is_array($geometry) ? ($geometry['coordinates'] ?? null) : null;
        if (!is_array($coordinates)) {
            return null;
        }

        $longitude = $coordinates[0] ?? null;
        $latitude = $coordinates[1] ?? null;
        if (!is_numeric($longitude) || !is_numeric($latitude)) {
            return null;
        }

        return [(float) $latitude, (float) $longitude];
    }

    /**
     * @param array<string, mixed> $properties
     */
    private function externalId(array $properties): ?string
    {
        $type = match (strtoupper($this->stringVal($properties['osm_type'] ?? ''))) {
            'N' => 'node',
            'W' => 'way',
            'R' => 'relation',
            default => null,
        };
        if ($type === null) {
            return null;
        }

        $id = $properties['osm_id'] ?? null;
        if (is_int($id)) {
            $normalizedId = $id;
        } elseif (is_string($id) && ctype_digit($id)) {
            $normalizedId = (int) $id;
        } else {
            return null;
        }

        return $normalizedId > 0 ? $type . '/' . $normalizedId : null;
    }

    private function stringVal(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
