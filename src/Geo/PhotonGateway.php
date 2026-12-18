<?php

declare(strict_types=1);

namespace App\Geo;

use App\Exception\GeoImportException;
use App\Geo\Dto\CityRecord;
use App\Photon\PhotonHttpClient;

final class PhotonGateway
{
    private const int RESULT_LIMIT = 10;
    /** @var list<string> */
    private const array PLACE_VALUES = ['city', 'town', 'village', 'municipality', 'borough', 'suburb', 'quarter', 'hamlet'];
    /** @var list<string> */
    private const array PLACE_TYPES = ['city', 'town', 'village', 'municipality', 'borough', 'suburb', 'quarter', 'hamlet'];

    public function __construct(
        private readonly PhotonHttpClient $client,
    ) {
    }

    public function findCityByName(string $name, ?string $countryIso = null): ?CityRecord
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $countryIso = $countryIso !== null ? strtoupper(trim($countryIso)) : null;
        if ($countryIso === '') {
            $countryIso = null;
        }

        $body = $this->client->get('/api/', [
            'q' => $name,
            'limit' => self::RESULT_LIMIT,
        ]);

        if (!is_array($body['features'] ?? null)) {
            throw new GeoImportException('Unerwartete Antwort der Photon-API.');
        }

        foreach ($body['features'] as $feature) {
            $record = $this->mapFeature($feature, $countryIso);
            if ($record !== null) {
                return $record;
            }
        }

        return null;
    }

    private function mapFeature(mixed $feature, ?string $countryIso): ?CityRecord
    {
        if (!is_array($feature)) {
            return null;
        }

        $properties = $feature['properties'] ?? null;
        $geometry = $feature['geometry'] ?? null;
        if (!is_array($properties) || !is_array($geometry)) {
            return null;
        }

        $key = $properties['osm_key'] ?? null;
        $value = $properties['osm_value'] ?? null;
        $type = $properties['type'] ?? null;
        $isPlace = (is_string($key) && $key === 'place' && is_string($value) && in_array($value, self::PLACE_VALUES, true))
            || (is_string($type) && in_array($type, self::PLACE_TYPES, true));
        if (!$isPlace) {
            return null;
        }

        $name = $properties['name'] ?? null;
        $country = $properties['countrycode'] ?? null;
        if (!is_string($name) || trim($name) === '' || !is_string($country) || trim($country) === '') {
            return null;
        }

        $country = strtoupper(trim($country));
        if ($countryIso !== null && $country !== $countryIso) {
            return null;
        }

        $coordinates = $geometry['coordinates'] ?? null;
        if (!is_array($coordinates) || count($coordinates) < 2) {
            return null;
        }

        $longitude = $coordinates[0] ?? null;
        $latitude = $coordinates[1] ?? null;
        if (!is_numeric($longitude) || !is_numeric($latitude)) {
            return null;
        }

        $population = $properties['population'] ?? null;

        return new CityRecord(
            null,
            trim($name),
            $country,
            (float) $latitude,
            (float) $longitude,
            is_numeric($population) ? (int) $population : null,
            null,
            CityRecord::SOURCE_OPENSTREETMAP,
        );
    }
}
