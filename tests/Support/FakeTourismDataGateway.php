<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Destination;
use App\Tourism\Contract\TourismDataGatewayInterface;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;

/**
 * Deterministic in-memory replacement for the Overpass gateway.
 */
final class FakeTourismDataGateway implements TourismDataGatewayInterface
{
    /** @var list<PoiRecord> */
    public array $pois = [];

    /** @var list<AccommodationRecord> */
    public array $accommodations = [];

    /** @var list<ActivityRecord> */
    public array $activities = [];

    public bool $fail = false;

    public function reset(): void
    {
        $this->pois = [];
        $this->accommodations = [];
        $this->activities = [];
        $this->fail = false;
    }

    /** @return list<PoiRecord> */
    public function findPointsOfInterest(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice($this->pois, 0, $limit);
    }

    /** @return list<AccommodationRecord> */
    public function findAccommodations(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice($this->accommodations, 0, $limit);
    }

    /** @return list<ActivityRecord> */
    public function findActivities(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice($this->activities, 0, $limit);
    }

    private function assertHealthy(): void
    {
        if ($this->fail) {
            throw new \App\Exception\GeoImportException('Fake tourism gateway failure.');
        }
    }
}
