<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Destination;
use App\Exception\GeoImportException;
use App\Tourism\Contract\TourismDataGatewayInterface;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use App\Tourism\Dto\TransitStopRecord;

/**
 * Deterministic in-memory replacement for the Overpass gateway. Storage is
 * static because the functional test kernel reboots between requests and
 * would otherwise discard instance state.
 */
final class FakeTourismDataGateway implements TourismDataGatewayInterface
{
    /** @var list<PoiRecord> */
    public static array $pois = [];

    /** @var list<AccommodationRecord> */
    public static array $accommodations = [];

    /** @var list<ActivityRecord> */
    public static array $activities = [];

    /** @var list<PoiRecord> */
    public static array $gastronomy = [];

    /** @var list<TransitStopRecord> */
    public static array $transitStops = [];

    public static bool $fail = false;

    /** Number of upcoming gateway calls that fail (across all find*
     * methods), e.g. to simulate a temporarily unavailable Overpass
     * endpoint during a planning retry. Decremented per failing call. */
    public static int $failingCalls = 0;

    public static function reset(): void
    {
        self::$pois = [];
        self::$accommodations = [];
        self::$activities = [];
        self::$gastronomy = [];
        self::$transitStops = [];
        self::$fail = false;
        self::$failingCalls = 0;
    }

    /** @return list<PoiRecord> */
    public function findPointsOfInterest(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice(self::$pois, 0, $limit);
    }

    /** @return list<AccommodationRecord> */
    public function findAccommodations(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice(self::$accommodations, 0, $limit);
    }

    /** @return list<ActivityRecord> */
    public function findActivities(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice(self::$activities, 0, $limit);
    }

    /** @return list<PoiRecord> */
    public function findGastronomy(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice(self::$gastronomy, 0, $limit);
    }

    /** @return list<TransitStopRecord> */
    public function findTransitStops(Destination $destination, int $limit): array
    {
        $this->assertHealthy();

        return array_slice(self::$transitStops, 0, $limit);
    }

    private function assertHealthy(): void
    {
        if (self::$fail) {
            throw new GeoImportException('Fake tourism gateway failure.');
        }

        if (self::$failingCalls > 0) {
            --self::$failingCalls;
            throw new GeoImportException('Fake tourism gateway failure.');
        }
    }
}
