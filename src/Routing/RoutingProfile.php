<?php

declare(strict_types=1);

namespace App\Routing;

/**
 * RI-5: internal routing profiles mapped to OpenRouteService profiles
 * (https://openrouteservice.org/dev/#/api-docs/v2/directions). mobility
 * "public_transport" routes the walking leg only (no timetable data in
 * stage 1).
 */
final class RoutingProfile
{
    public const string WALK = 'walk';
    public const string CAR = 'rental_car';
    public const string BIKE = 'bike';

    /** @var array<string, string> internal profile => ORS profile */
    public const array ORS_PROFILE_MAP = [
        self::WALK => 'foot-walking',
        self::CAR => 'driving-car',
        self::BIKE => 'cycling-regular',
    ];

    public static function orsProfile(string $profile): ?string
    {
        return self::ORS_PROFILE_MAP[$profile] ?? null;
    }

    /**
     * Maps a trip mobility choice to the routing profile used between plan
     * elements. public_transport routes the walking leg, like walk.
     */
    public static function fromMobility(string $mobility): ?string
    {
        return match ($mobility) {
            'walk', 'public_transport' => self::WALK,
            'rental_car' => self::CAR,
            'bike' => self::BIKE,
            default => null,
        };
    }
}
