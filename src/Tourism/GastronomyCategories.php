<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * Internal gastronomy categories imported from OSM (amenity=*). Only
 * categories actually recorded in OSM are used; no invented details.
 */
final class GastronomyCategories
{
    public const string CATEGORY_RESTAURANT = 'restaurant';
    public const string CATEGORY_CAFE = 'cafe';
    public const string CATEGORY_FAST_FOOD = 'fast_food';
    public const string CATEGORY_BAR = 'bar';
    public const string CATEGORY_PUB = 'pub';
    public const string CATEGORY_ICE_CREAM = 'ice_cream';
    public const string CATEGORY_BIERGARTEN = 'biergarten';

    /** @var array<string, string> Kategorie => deutsche Bezeichnung */
    public const array LABELS = [
        self::CATEGORY_RESTAURANT => 'Restaurant',
        self::CATEGORY_CAFE => 'Café',
        self::CATEGORY_FAST_FOOD => 'Schnellimbiss',
        self::CATEGORY_BAR => 'Bar',
        self::CATEGORY_PUB => 'Pub',
        self::CATEGORY_ICE_CREAM => 'Eiscafé',
        self::CATEGORY_BIERGARTEN => 'Biergarten',
    ];

    /** @var array<string, string> OSM amenity values mapped to internal gastronomy categories */
    public const array AMENITY_MAP = [
        'restaurant' => self::CATEGORY_RESTAURANT,
        'cafe' => self::CATEGORY_CAFE,
        'fast_food' => self::CATEGORY_FAST_FOOD,
        'bar' => self::CATEGORY_BAR,
        'pub' => self::CATEGORY_PUB,
        'ice_cream' => self::CATEGORY_ICE_CREAM,
        'biergarten' => self::CATEGORY_BIERGARTEN,
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return array_values(self::AMENITY_MAP);
    }
}
