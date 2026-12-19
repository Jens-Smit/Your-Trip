<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Exception\GeoImportException;
use App\Geo\Contract\GeoDataGatewayInterface;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;

/**
 * Deterministic in-memory replacement for the GeoNames gateway. Storage is
 * static because the functional test kernel reboots between requests and
 * would otherwise discard instance state.
 */
final class FakeGeoDataGateway implements GeoDataGatewayInterface
{
    /** @var list<CountryRecord> */
    public static array $countries = [];

    /** @var array<string, list<RegionRecord>> */
    public static array $regionsByCountry = [];

    /** @var array<int, list<RegionRecord>> */
    public static array $subRegionsByParent = [];

    /** @var array<string, list<CityRecord>> */
    public static array $citiesByCountry = [];

    /** @var array<string, CityRecord> lowercase name => record */
    public static array $citiesByName = [];

    public static bool $fail = false;

    public static function reset(): void
    {
        self::$countries = [];
        self::$regionsByCountry = [];
        self::$subRegionsByParent = [];
        self::$citiesByCountry = [];
        self::$citiesByName = [];
        self::$fail = false;
    }

    /** @return list<CountryRecord> */
    public function findCountries(string $continentCode): array
    {
        $this->assertHealthy();

        return array_values(array_filter(
            self::$countries,
            static fn (CountryRecord $record): bool => strtoupper($continentCode) === 'EU',
        ));
    }

    /** @return list<RegionRecord> */
    public function findRegions(string $countryIso): array
    {
        $this->assertHealthy();

        return self::$regionsByCountry[strtoupper($countryIso)] ?? [];
    }

    /** @return list<RegionRecord> */
    public function findSubRegions(int $parentGeonamesId): array
    {
        $this->assertHealthy();

        return self::$subRegionsByParent[$parentGeonamesId] ?? [];
    }

    /** @return list<CityRecord> */
    public function findCities(string $countryIso, int $minPopulation, int $maxRows = 500): array
    {
        $this->assertHealthy();

        $cities = self::$citiesByCountry[strtoupper($countryIso)] ?? [];

        return array_values(array_filter(
            $cities,
            static fn (CityRecord $record): bool => $record->population === null || $record->population >= $minPopulation,
        ));
    }

    public function findCityByName(string $name, ?string $countryIso = null): ?CityRecord
    {
        $this->assertHealthy();

        $normalizer = new \App\Geo\TextNormalizer();
        $normalized = $normalizer->normalizeSearchKey($name);

        foreach (self::$citiesByName as $record) {
            if ($normalizer->normalizeSearchKey($record->name) === $normalized) {
                if ($countryIso !== null && $record->countryIso !== strtoupper($countryIso)) {
                    return null;
                }

                return $record;
            }
        }

        return null;
    }

    public static function addCountry(CountryRecord $record): void
    {
        self::$countries[] = $record;
    }

    public static function addRegion(string $countryIso, RegionRecord $record): void
    {
        self::$regionsByCountry[strtoupper($countryIso)][] = $record;
    }

    public static function addCity(CityRecord $record): void
    {
        self::$citiesByCountry[$record->countryIso][] = $record;
        self::$citiesByName[mb_strtolower($record->name)] = $record;
    }

    private function assertHealthy(): void
    {
        if (self::$fail) {
            throw new GeoImportException('Fake gateway failure.');
        }
    }
}
