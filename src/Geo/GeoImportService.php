<?php

declare(strict_types=1);

namespace App\Geo;

use App\Entity\Country;
use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\GeoImportRun;
use App\Entity\Region;
use App\Exception\GeoImportException;
use App\Geo\Contract\GeoDataGatewayInterface;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Geo\Dto\RegionRecord;
use App\Repository\CountryRepository;
use App\Repository\DataSourceRepository;
use App\Repository\DestinationRepository;
use App\Repository\RegionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Psr\Log\LoggerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Imports geographic reference data (countries, regions, cities) and creates
 * destination records for cities. Writes are idempotent upserts keyed by
 * the external identifier when one is available; records with a manual
 * override are never updated by automated imports.
 */
class GeoImportService
{
    public function __construct(
        private readonly GeoDataGatewayInterface $gateway,
        private readonly CountryRepository $countryRepository,
        private readonly RegionRepository $regionRepository,
        private readonly DestinationRepository $destinationRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly SluggerInterface $slugger,
        private readonly TextNormalizer $textNormalizer,
        private readonly LoggerInterface $logger,
        #[Autowire(param: 'app.geo.default_min_city_population')]
        private readonly int $defaultMinCityPopulation = 15000,
        #[Autowire(param: 'app.geo.import_admin2')]
        private readonly bool $importAdmin2 = false,
    ) {
    }

    /**
     * @return array{countries: int, isoCodes: list<string>, requests: int}
     */
    public function importCountries(string $continentCode, GeoImportRun $run): array
    {
        $source = $this->geonamesSource();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $records = $this->gateway->findCountries($continentCode);
        $isoCodes = [];
        $requests = 1;
        foreach ($records as $record) {
            $country = $this->upsertCountry($record, $source, $now);
            $country->setLastSyncedAt($now);
            $isoCodes[] = $country->getIsoCode();
            $run->incrementCountries();
            $this->logger->info('Imported country.', ['iso' => $country->getIsoCode()]);
        }

        $source->markRun($now);
        $this->entityManager->flush();

        return ['countries' => count($records), 'isoCodes' => $isoCodes, 'requests' => $requests];
    }

    /**
     * @return array{regions: int, cities: int, requests: int}
     */
    public function importCountry(string $countryIso, GeoImportRun $run): array
    {
        $iso = strtoupper($countryIso);
        $source = $this->geonamesSource();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $requests = 0;
        $country = $this->countryRepository->findOneByIsoCode($iso);
        if ($country === null) {
            $records = $this->gateway->findCountries(Continent::forCountry($iso) ?? 'EU');
            ++$requests;
            $found = null;
            foreach ($records as $record) {
                if ($record->isoCode === $iso) {
                    $found = $record;
                    break;
                }
            }

            if ($found === null) {
                throw new GeoImportException(sprintf('Land "%s" konnte in der Datenquelle nicht gefunden werden.', $iso));
            }

            $country = $this->upsertCountry($found, $source, $now);
            $run->incrementCountries();
        }

        $admin1 = $this->gateway->findRegions($iso);
        ++$requests;
        $admin1ByGeonamesId = [];
        foreach ($admin1 as $record) {
            $region = $this->upsertRegion($country, $record, null, $source, $now);
            $admin1ByGeonamesId[$record->geonamesId] = $region;
            $run->incrementRegions();
        }

        if ($this->importAdmin2) {
            foreach ($admin1ByGeonamesId as $geonamesId => $region) {
                foreach ($this->gateway->findSubRegions($geonamesId) as $subRecord) {
                    $this->upsertRegion($country, $subRecord, $region, $source, $now);
                    $run->incrementRegions();
                }
                ++$requests;
            }
        }

        $cities = $this->gateway->findCities($iso, $this->defaultMinCityPopulation);
        ++$requests;
        foreach ($cities as $record) {
            $this->upsertDestination($country, $admin1ByGeonamesId[$record->admin1GeonamesId ?? 0] ?? null, $record, $source, $now);
            $run->incrementCities();
        }

        $source->markRun($now);
        $this->entityManager->flush();

        return ['regions' => count($admin1), 'cities' => count($cities), 'requests' => $requests];
    }

    /**
     * Creates or updates a destination for a single city, used for the
     * on-demand resolution of destinations that are not yet imported.
     */
    public function importCity(CityRecord $record): Destination
    {
        $source = $this->dataSourceRepository->findOrCreate($record->sourceKey);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $country = $this->countryRepository->findOneByIsoCode($record->countryIso);
        if ($country === null) {
            $countryName = $this->textNormalizer->countryDisplayName($record->countryIso);
            $country = new Country($record->countryIso, $countryName, 0, $record->latitude, $record->longitude);
            $country->setDataSource($source);
            $country->setLastSyncedAt($now);
            $this->entityManager->persist($country);
        }

        $region = null;
        if ($record->admin1GeonamesId !== null) {
            $region = $this->regionRepository->findOneByGeonamesId($record->admin1GeonamesId);
        }

        $destination = $this->upsertDestination($country, $region, $record, $source, $now);
        $this->entityManager->flush();

        return $destination;
    }

    private function upsertCountry(CountryRecord $record, DataSource $source, \DateTimeImmutable $now): Country
    {
        $country = $this->countryRepository->findOneByIsoCode($record->isoCode)
            ?? $this->countryRepository->findOneByGeonamesId($record->geonamesId);

        $displayName = $this->textNormalizer->countryDisplayName($record->isoCode);

        if ($country === null) {
            $country = new Country($record->isoCode, $displayName, $record->geonamesId, $record->latitude, $record->longitude);
            $this->entityManager->persist($country);
        } else {
            $country->setName($displayName);
            $country->setCoordinates($record->latitude, $record->longitude);
        }

        $country->setDataSource($source);
        $country->setLastSyncedAt($now);

        return $country;
    }

    private function upsertRegion(
        Country $country,
        RegionRecord $record,
        ?Region $parent,
        DataSource $source,
        \DateTimeImmutable $now,
    ): Region {
        $region = $this->regionRepository->findOneByGeonamesId($record->geonamesId);

        if ($region === null) {
            $existing = $this->regionRepository->findOneBy(['country' => $country, 'code' => $record->code]);
            $region = $existing ?? new Region($country, $record->code, $record->name, $record->type, $record->geonamesId, $record->latitude, $record->longitude);
            $this->entityManager->persist($region);
        }

        $region->setName($record->name);
        $region->setCoordinates($record->latitude, $record->longitude);
        $region->setParent($parent);
        $region->setDataSource($source);
        $region->setLastSyncedAt($now);

        return $region;
    }

    private function upsertDestination(
        Country $country,
        ?Region $region,
        CityRecord $record,
        DataSource $source,
        \DateTimeImmutable $now,
    ): Destination {
        $existing = $record->geonamesId !== null && $record->geonamesId > 0
            ? $this->destinationRepository->findOneByGeonamesId($record->geonamesId)
            : null;
        if ($existing === null && $record->geonamesId === null && $country->getId() !== null) {
            $existing = $this->destinationRepository->findOneBy([
                'name' => $record->name,
                'countryEntity' => $country,
            ]);
        }

        $countryDisplayName = $this->textNormalizer->countryDisplayName($country->getName());

        if ($existing !== null) {
            if ($existing->isManualOverride()) {
                $this->logger->info('Skipping manual destination during geo import.', ['slug' => $existing->getSlug()]);

                return $existing;
            }

            $existing->setName($record->name);
            $existing->setCoordinates($record->latitude, $record->longitude);
            $existing->setPopulation($record->population);
            $existing->setCountry($countryDisplayName);
            $existing->setCountryEntity($country);
            $existing->setRegion($region);
            $existing->setLastSyncedAt($now);

            return $existing;
        }

        $slug = $this->uniqueSlug($record->name, $record->geonamesId);
        $destination = new Destination(
            $slug,
            $record->name,
            $countryDisplayName,
            'Automatisch angelegtes Reiseziel',
            sprintf(
                '%s ist ein automatisch aus offenen Geodaten (%s, %s) angelegtes Reiseziel. Redaktionelle Beschreibungen folgen schrittweise.',
                $record->name,
                $source->getName(),
                $source->getLicense(),
            ),
            '',
            3,
        );
        $destination->setCoordinates($record->latitude, $record->longitude);
        $destination->setGeonamesId($record->geonamesId);
        $destination->setPopulation($record->population);
        $destination->setCountryEntity($country);
        $destination->setRegion($region);
        $destination->setDataSource($source);
        $destination->setLastSyncedAt($now);
        $this->entityManager->persist($destination);

        return $destination;
    }

    /**
     * Slug with duplicate protection: a numeric suffix is appended when the
     * plain slug is already used by a different external record.
     */
    private function uniqueSlug(string $name, ?int $geonamesId): string
    {
        $slug = $this->slugger->slug($name)->lower()->toString();
        $candidate = $slug;
        $suffix = 2;
        $hasExternalId = $geonamesId !== null && $geonamesId > 0;

        while (true) {
            $existing = $this->destinationRepository->findOneBySlugIncludingUnpublished($candidate);
            if ($existing === null || ($hasExternalId && $existing->getGeonamesId() === $geonamesId)) {
                return $candidate;
            }

            $candidate = sprintf('%s-%d', $slug, $suffix);
            ++$suffix;
        }
    }

    private function geonamesSource(): DataSource
    {
        return $this->dataSourceRepository->findOrCreate(DataSource::GEONAMES);
    }
}
