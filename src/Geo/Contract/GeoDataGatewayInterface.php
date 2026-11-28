<?php

declare(strict_types=1);

namespace App\Geo\Contract;

use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;

/**
 * Port for geographic reference data (countries, administrative regions,
 * cities). Implementations wrap a concrete open data source and must
 * document their license and rate limits.
 */
interface GeoDataGatewayInterface
{
    /**
     * @return list<CountryRecord>
     */
    public function findCountries(string $continentCode): array;

    /**
     * Top-level administrative regions (states, provinces) of a country.
     *
     * @return list<RegionRecord>
     */
    public function findRegions(string $countryIso): array;

    /**
     * Sub-regions (districts, counties) of a parent region.
     *
     * @return list<RegionRecord>
     */
    public function findSubRegions(int $parentGeonamesId): array;

    /**
     * Cities and municipalities of a country above the given population
     * threshold.
     *
     * @return list<CityRecord>
     */
    public function findCities(string $countryIso, int $minPopulation, int $maxRows = 500): array;

    /**
     * Single city lookup by (fuzzy) name, used when a user plans a trip to
     * a destination that is not in the database yet.
     */
    public function findCityByName(string $name, ?string $countryIso = null): ?CityRecord;
}
