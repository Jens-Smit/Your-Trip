<?php

declare(strict_types=1);

namespace App\Geo;

use App\Exception\GeoImportException;
use App\Geo\Contract\GeoDataGatewayInterface;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;
use Psr\Log\LoggerInterface;

final class FallbackGeoDataGateway implements GeoDataGatewayInterface
{
    public function __construct(
        private readonly GeoDataGatewayInterface $primary,
        private readonly PhotonGateway $fallback,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** @return list<CountryRecord> */
    public function findCountries(string $continentCode): array
    {
        return $this->primary->findCountries($continentCode);
    }

    /** @return list<RegionRecord> */
    public function findRegions(string $countryIso): array
    {
        return $this->primary->findRegions($countryIso);
    }

    /** @return list<RegionRecord> */
    public function findSubRegions(int $parentGeonamesId): array
    {
        return $this->primary->findSubRegions($parentGeonamesId);
    }

    /** @return list<CityRecord> */
    public function findCities(string $countryIso, int $minPopulation, int $maxRows = 500): array
    {
        return $this->primary->findCities($countryIso, $minPopulation, $maxRows);
    }

    public function findCityByName(string $name, ?string $countryIso = null): ?CityRecord
    {
        try {
            return $this->primary->findCityByName($name, $countryIso);
        } catch (GeoImportException $exception) {
            $this->logger->warning('Primary city lookup failed; trying Photon fallback.', [
                'exception' => $exception::class,
            ]);
        }

        try {
            return $this->fallback->findCityByName($name, $countryIso);
        } catch (GeoImportException $exception) {
            $this->logger->warning('Photon city lookup failed.', [
                'exception' => $exception::class,
            ]);

            throw $exception;
        }
    }
}
