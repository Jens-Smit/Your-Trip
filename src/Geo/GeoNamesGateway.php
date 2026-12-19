<?php

declare(strict_types=1);

namespace App\Geo;

use App\Geo\Contract\GeoDataGatewayInterface;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;
use App\Exception\GeoImportException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Adapter for the GeoNames web services (https://www.geonames.org/export/web-services.html).
 *
 * GeoNames data is licensed under Creative Commons Attribution 4.0; the
 * attribution is stored via the DataSource entity. The free service tier is
 * rate limited, therefore a configurable minimum interval between requests
 * is enforced and a configured username is required.
 */
final class GeoNamesGateway implements GeoDataGatewayInterface
{
    private const string BASE_URL = 'https://api.geonames.org';
    private const int PAGINATION_HARD_CAP = 20;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire(env: 'GEONAMES_USERNAME')]
        private readonly string $username,
        #[Autowire(param: 'app.geonames.min_request_interval_ms')]
        private readonly int $minRequestIntervalMs = 1200,
    ) {
    }

    /** @return list<CountryRecord> */
    public function findCountries(string $continentCode): array
    {
        $data = $this->request('searchJSON', [
            'featureClass' => 'P',
            'featureCode' => 'PCLI',
            'continentCode' => $continentCode,
            'maxRows' => 1000,
        ]);

        $records = [];
        foreach ($data as $entry) {
            $isoCode = $entry['countryCode'] ?? null;
            if (!is_string($isoCode) || $isoCode === '') {
                continue;
            }

            $records[] = new CountryRecord(
                $this->intVal($entry['geonameId'] ?? null),
                strtoupper($isoCode),
                $this->stringVal($entry['name'] ?? ''),
                $this->floatVal($entry['lat'] ?? 0),
                $this->floatVal($entry['lng'] ?? 0),
            );
        }

        return $records;
    }

    /** @return list<RegionRecord> */
    public function findRegions(string $countryIso): array
    {
        $entries = $this->request('searchJSON', [
            'country' => strtoupper($countryIso),
            'featureCode' => 'ADM1',
            'maxRows' => 1000,
        ]);

        $records = [];
        foreach ($entries as $entry) {
            $records[] = $this->regionRecord($entry, 'admin1');
        }

        return $records;
    }

    /** @return list<RegionRecord> */
    public function findSubRegions(int $parentGeonamesId): array
    {
        $entries = $this->request('childrenJSON', ['geonameId' => $parentGeonamesId, 'maxRows' => 1000]);

        $records = [];
        foreach ($entries as $entry) {
            $records[] = $this->regionRecord($entry, 'admin2', $parentGeonamesId);
        }

        return $records;
    }

    /** @return list<CityRecord> */
    public function findCities(string $countryIso, int $minPopulation, int $maxRows = 500): array
    {
        $records = [];
        $startRow = 0;
        $rows = max(1, min($maxRows, 1000));

        for ($page = 0; $page < self::PAGINATION_HARD_CAP; ++$page) {
            $entries = $this->request('searchJSON', array_filter([
                'country' => strtoupper($countryIso),
                'featureClass' => 'P',
                'cities' => $this->populationBucket($minPopulation),
                'orderby' => 'population',
                'maxRows' => $rows,
                'startRow' => $startRow,
            ], static fn ($value): bool => $value !== null));

            foreach ($entries as $entry) {
                $population = $entry['population'] ?? null;
                if ($minPopulation > 0 && (!is_int($population) || $population < $minPopulation)) {
                    continue;
                }

                $records[] = new CityRecord(
                    $this->intVal($entry['geonameId'] ?? null),
                    $this->stringVal($entry['name'] ?? ''),
                    strtoupper($this->stringVal($entry['countryCode'] ?? $countryIso)),
                    $this->floatVal($entry['lat'] ?? 0),
                    $this->floatVal($entry['lng'] ?? 0),
                    is_int($population) ? $population : null,
                    $this->optionalIntVal($entry['adminId1'] ?? null),
                );
            }

            if (count($entries) < $rows) {
                break;
            }

            $startRow += $rows;
        }

        return $records;
    }

    public function findCityByName(string $name, ?string $countryIso = null): ?CityRecord
    {
        $entries = $this->request('searchJSON', array_filter([
            'q' => $name,
            'featureClass' => 'P',
            'isNameRequired' => 'true',
            'orderby' => 'population',
            'maxRows' => 10,
            'country' => $countryIso !== null ? strtoupper($countryIso) : null,
        ], static fn ($value) => $value !== null));

        $candidates = [];
        foreach ($entries as $entry) {
            $population = $entry['population'] ?? null;
            $candidates[] = new CityRecord(
                $this->intVal($entry['geonameId'] ?? null),
                $this->stringVal($entry['name'] ?? ''),
                strtoupper($this->stringVal($entry['countryCode'] ?? '')),
                $this->floatVal($entry['lat'] ?? 0),
                $this->floatVal($entry['lng'] ?? 0),
                is_int($population) ? $population : null,
                $this->optionalIntVal($entry['adminId1'] ?? null),
            );
        }

        foreach ($candidates as $candidate) {
            if ($candidate->population !== null && $candidate->population > 0) {
                return $candidate;
            }
        }

        return $candidates[0] ?? null;
    }

    /**
     * @param array<string, mixed> $query
     *
     * @return list<array<string, mixed>>
     */
    private function request(string $endpoint, array $query): array
    {
        if ($this->username === '') {
            throw new GeoImportException('GeoNames-Benutzername ist nicht konfiguriert (GEONAMES_USERNAME).');
        }

        if ($this->minRequestIntervalMs > 0) {
            usleep($this->minRequestIntervalMs * 1000);
        }

        $url = sprintf('%s/%s?%s', self::BASE_URL, $endpoint, http_build_query($query + ['username' => $this->username]));

        try {
            $response = $this->httpClient->request('GET', $url);
            $body = $response->toArray(throw: false);
        } catch (TransportExceptionInterface|DecodingExceptionInterface $exception) {
            throw new GeoImportException('GeoNames-API nicht erreichbar oder mit ungültiger Antwort.', 0, $exception);
        }

        if (is_array($body['geonames'] ?? null)) {
            /** @var list<array<string, mixed>> $entries */
            $entries = $body['geonames'];

            return $entries;
        }

        $status = is_array($body['status'] ?? null) ? $body['status'] : null;
        if (is_array($status) && is_string($status['message'] ?? null)) {
            throw new GeoImportException(sprintf('GeoNames-Fehler: %s', mb_substr(is_string($status['message']) ? $status['message'] : '', 0, 300)));
        }

        throw new GeoImportException('Unerwartete Antwort der GeoNames-API.');
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function regionRecord(array $entry, string $type, ?int $parentGeonamesId = null): RegionRecord
    {
        return new RegionRecord(
            $this->intVal($entry['geonameId'] ?? null),
            $this->stringVal($entry['adminCode1'] ?? '') !== '' ? $this->stringVal($entry['adminCode1'] ?? '') : (string) $this->intVal($entry['geonameId'] ?? null),
            $this->stringVal($entry['name'] ?? ''),
            $type,
            $this->floatVal($entry['lat'] ?? 0),
            $this->floatVal($entry['lng'] ?? 0),
            $parentGeonamesId,
        );
    }

    /**
     * GeoNames supports the predefined city filters cities500, cities1000,
     * cities5000 and cities15000; everything else is filtered locally.
     */
    private function populationBucket(int $minPopulation): string
    {
        if ($minPopulation <= 500) {
            return 'cities500';
        }

        if ($minPopulation <= 1000) {
            return 'cities1000';
        }

        if ($minPopulation <= 5000) {
            return 'cities5000';
        }

        return 'cities15000';
    }

    private function intVal(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value) || (is_string($value) && $value !== '')) {
            return (int) $value;
        }

        return 0;
    }

    private function optionalIntVal(mixed $value): ?int
    {
        return is_int($value) ? $value : null;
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
}
