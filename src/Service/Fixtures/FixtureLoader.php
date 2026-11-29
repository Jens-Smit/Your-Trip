<?php

declare(strict_types=1);

namespace App\Service\Fixtures;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\Place;
use App\Repository\DataSourceRepository;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * AP-10: reproducible, idempotent fixtures for development, E2E and test
 * environments. Loading the same fixture file twice produces the same
 * database state (upsert by slug); manual edits are preserved for records
 * with manual_override.
 */
final class FixtureLoader
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly DataSourceRepository $dataSourceRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly string $fixturesDir,
    ) {
    }

    /**
     * @return array{created: int, updated: int, placesCreated: int, placesUpdated: int}
     */
    public function loadFile(string $filename): array
    {
        $path = rtrim($this->fixturesDir, '/').'/'.$filename;
        if (!is_file($path)) {
            throw new \InvalidArgumentException(sprintf('Fixture-Datei nicht gefunden: %s', $path));
        }

        /** @var array<string, mixed> $data */
        $data = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);

        $destinationData = $data['destination'] ?? null;
        if (!is_array($destinationData)) {
            throw new \InvalidArgumentException(sprintf('Fixture %s enthaelt kein "destination"-Objekt.', $filename));
        }

        $counts = ['created' => 0, 'updated' => 0, 'placesCreated' => 0, 'placesUpdated' => 0];
        $dataSource = $this->manualDataSource();
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        $slugValue = $destinationData['slug'] ?? '';
        $slug = is_string($slugValue) ? $slugValue : '';
        $destination = $this->destinationRepository->findOneBySlugIncludingUnpublished($slug);

        if ($destination === null) {
            $name = $destinationData['name'] ?? $slug;
            $country = $destinationData['country'] ?? '';
            $tagline = $destinationData['tagline'] ?? '';
            $description = $destinationData['description'] ?? '';
            $bestSeason = $destinationData['bestSeason'] ?? '';
            $stayDays = $destinationData['recommendedStayDays'] ?? 2;
            $destination = new Destination(
                $slug,
                is_string($name) ? $name : $slug,
                is_string($country) ? $country : '',
                is_string($tagline) ? $tagline : '',
                is_string($description) ? $description : '',
                is_string($bestSeason) ? $bestSeason : '',
                is_int($stayDays) ? $stayDays : 2,
            );
            $this->entityManager->persist($destination);
            ++$counts['created'];
        } else {
            ++$counts['updated'];
        }

        if (!$destination->isManualOverride()) {
            $tagline = $destinationData['tagline'] ?? null;
            $description = $destinationData['description'] ?? null;
            $bestSeason = $destinationData['bestSeason'] ?? null;
            if (is_string($tagline)) {
                $destination->setTagline($tagline);
            }
            if (is_string($description)) {
                $destination->setDescription($description);
            }
            if (is_string($bestSeason)) {
                $destination->setBestSeason($bestSeason);
            }
        }
        $published = $destinationData['published'] ?? true;
        $destination->setPublished(is_bool($published) ? $published : true);
        $destination->setManualOverride(true);
        $destination->setDataSource($dataSource);
        $destination->setLastSyncedAt($now);

        $placeDataList = $data['places'] ?? [];
        foreach (is_array($placeDataList) ? $placeDataList : [] as $placeData) {
            if (!is_array($placeData)) {
                continue;
            }

            $placeSlugValue = $placeData['slug'] ?? '';
            $placeSlug = is_string($placeSlugValue) ? $placeSlugValue : '';
            if ($placeSlug === '') {
                continue;
            }
            $place = $this->placeRepository->findOneBy(['slug' => $placeSlug]);

            if ($place === null) {
                $name = $placeData['name'] ?? $placeSlug;
                $category = $placeData['category'] ?? 'sight';
                $description = $placeData['description'] ?? '';
                $latitude = $placeData['latitude'] ?? 0.0;
                $longitude = $placeData['longitude'] ?? 0.0;
                $place = new Place(
                    $destination,
                    $placeSlug,
                    is_string($name) ? $name : $placeSlug,
                    is_string($category) ? $category : 'sight',
                    is_string($description) ? $description : '',
                    is_float($latitude) ? $latitude : 0.0,
                    is_float($longitude) ? $longitude : 0.0,
                );
                $place->setDestination($destination);
                $this->entityManager->persist($place);
                ++$counts['placesCreated'];
            } else {
                ++$counts['placesUpdated'];
                $place->setDestination($destination);
            }

            $visitDuration = $placeData['visitDurationMinutes'] ?? null;
            $place->setVisitDurationMinutes(is_int($visitDuration) ? $visitDuration : null);
            $priceLevel = $placeData['priceLevel'] ?? null;
            $place->setPriceLevel(is_string($priceLevel) ? $priceLevel : null);
            $place->setDataSource($dataSource);
            $place->setManualOverride(true);
            $place->setLastSyncedAt($now);
        }

        $this->entityManager->flush();

        return $counts;
    }

    private function manualDataSource(): DataSource
    {
        $source = $this->dataSourceRepository->findOneBy(['key' => DataSource::MANUAL]);
        if ($source === null) {
            $source = new DataSource(
                DataSource::MANUAL,
                'Manuelle Pflege',
                'Proprietaer (YourTrip)',
                'YourTrip',
            );
            $this->entityManager->persist($source);
        }

        return $source;
    }
}
