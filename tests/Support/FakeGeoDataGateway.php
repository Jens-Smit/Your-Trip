<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Geo\Contract\GeoDataGatewayInterface;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;

/**
 * Deterministic in-memory replacement for the GeoNames gateway.
 */
final class FakeGeoDataGateway implements GeoDataGatewayInterface
{
    /** @var list<CountryRecord> */
    public array $countries = [];

    /** @var array<string, list<RegionRecord>> */
    public array $regionsByCountry = [];

    /** @var array<int, list<RegionRecord>> */
    public array $subRegionsByParent = [];

    /** @var array<string, list<CityRecord>> */
    public array $citiesByCountry = [];

    /** @var array<string, CityRecord> lowercase name => record */
    public array $citiesByName = [];

    public bool $fail = false;

    public function reset(): void
    {
        $this->countries = [];
        $this->regionsByCountry = [];
        $this->subRegionsByParent = [];
        $this->citiesByCountry = [];
        $this->citiesByName = [];
        $this->fail = false;
    }

    /** @return list<CountryRecord> */
    public function findCountries(string $continentCode): array
    {
        $this->assertHealthy();

        return array_values(array_filter(
            $this->countries,
            static fn (CountryRecord $record): bool => strtoupper($continentCode) === 'EU',
        ));
    }

    /** @return list<RegionRecord> */
    public function findRegions(string $countryIso): array
    {
        $this->assertHealthy();

        return $this->regionsByCountry[strtoupper($countryIso)] ?? [];
    }

    /** @return list<RegionRecord> */
    public function findSubRegions(int $parentGeonamesId): array
    {
        $this->assertHealthy();

        return $this->subRegionsByParent[$parentGeonamesId] ?? [];
    }

    /** @return list<CityRecord> */
    public function findCities(string $countryIso, int $minPopulation, int $maxRows = 500): array
    {
        $this->assertHealthy();

        $cities = $this->citiesByCountry[strtoupper($countryIso)] ?? [];

        return array_values(array_filter(
            $cities,
            static fn (CityRecord $record): bool => $record->population === null || $record->population >= $minPopulation,
        ));
    }

    public function findCityByName(string $name, ?string $countryIso = null): ?CityRecord
    {
        $this->assertHealthy();

        $record = $this->citiesByName[mb_strtolower(trim($name))] ?? null;
        if ($record !== null && $countryIso !== null && $record->countryIso !== strtoupper($countryIso)) {
            return null;
        }

        return $record;
    }

    public function addCountry(CountryRecord $record): void
    {
        $this->countries[] = $record;
    }

    public function addRegion(string $countryIso, RegionRecord $record): void
    {
        $this->regionsByCountry[strtoupper($countryIso)][] = $record;
    }

    public function addCity(CityRecord $record): void
    {
        $this->citiesByCountry[$record->countryIso][] = $record;
        $this->citiesByName[mb_strtolower($record->name)] = $record;
    }

    private function assertHealthy(): void
    {
        if ($this->fail) {
            throw new \App\Exception\GeoImportException('Fake gateway failure.');
        }
    }
}
