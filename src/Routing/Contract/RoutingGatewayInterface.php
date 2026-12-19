<?php

declare(strict_types=1);

namespace App\Routing\Contract;

use App\Routing\Dto\RouteResult;

/**
 * RI-5: port for routing between two points (distance, duration, route
 * geometry). Implementations wrap external routing APIs and must document
 * terms, quotas and the data actually transmitted. No timetable data:
 * public transport only routes the walking leg.
 */
interface RoutingGatewayInterface
{
    /**
     * @param string $profile          internal routing profile (RoutingProfile::*)
     * @param float  $fromLatitude     WGS84
     * @param float  $fromLongitude     WGS84
     * @param float  $toLatitude        WGS84
     * @param float  $toLongitude       WGS84
     */
    public function findRoute(string $profile, float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): ?RouteResult;
}
