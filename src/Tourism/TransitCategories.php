<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * RI-6: OSM tags mapped to internal transit stop categories (no timetable
 * data, no invented lines). Analogous to GastronomyCategories.
 */
final class TransitCategories
{
    public const string CATEGORY_PLATFORM = 'platform';
    public const string CATEGORY_BUS_STOP = 'bus_stop';
    public const string CATEGORY_TRAM_STOP = 'tram_stop';
    public const string CATEGORY_STATION = 'station';
    public const string CATEGORY_HALT = 'halt';
    public const string CATEGORY_BUS_STATION = 'bus_station';

    /** @var array<string, array<string, string>> OSM key => OSM value => internal category */
    public const array TAG_MAP = [
        'public_transport' => ['platform' => self::CATEGORY_PLATFORM],
        'highway' => ['bus_stop' => self::CATEGORY_BUS_STOP],
        'railway' => [
            'tram_stop' => self::CATEGORY_TRAM_STOP,
            'station' => self::CATEGORY_STATION,
            'halt' => self::CATEGORY_HALT,
        ],
        'amenity' => ['bus_station' => self::CATEGORY_BUS_STATION],
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return [
            self::CATEGORY_PLATFORM,
            self::CATEGORY_BUS_STOP,
            self::CATEGORY_TRAM_STOP,
            self::CATEGORY_STATION,
            self::CATEGORY_HALT,
            self::CATEGORY_BUS_STATION,
        ];
    }

    public static function categoryFor(string $key, string $value): ?string
    {
        return self::TAG_MAP[$key][$value] ?? null;
    }
}
