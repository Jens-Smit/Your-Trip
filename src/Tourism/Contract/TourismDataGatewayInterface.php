<?php

declare(strict_types=1);

namespace App\Tourism\Contract;

use App\Entity\Destination;
use App\Tourism\Dto\AccommodationRecord;
use App\Tourism\Dto\ActivityRecord;
use App\Tourism\Dto\PoiRecord;
use App\Tourism\Dto\TransitStopRecord;

/**
 * Port for tourist content (sights, accommodations, activities) around a
 * destination. Implementations wrap open or commercial data feeds and must
 * document license, attribution and rate limits.
 */
interface TourismDataGatewayInterface
{
    /**
     * @return list<PoiRecord>
     */
    public function findPointsOfInterest(Destination $destination, int $limit): array;

    /**
     * @return list<AccommodationRecord>
     */
    public function findAccommodations(Destination $destination, int $limit): array;

    /**
     * @return list<ActivityRecord>
     */
    public function findActivities(Destination $destination, int $limit): array;

    /**
     * Gastronomy (restaurants, cafes, bars, ...) around the destination.
     *
     * @return list<PoiRecord>
     */
    public function findGastronomy(Destination $destination, int $limit): array;

    /**
     * RI-6: transit stops (bus stops, tram stops, stations, platforms, ...)
     * around the destination. No timetable data in stage 1.
     *
     * @return list<TransitStopRecord>
     */
    public function findTransitStops(Destination $destination, int $limit): array;
}
