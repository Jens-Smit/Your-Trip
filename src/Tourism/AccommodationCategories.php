<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * RI-1: internal accommodation categories (hotel, hostel, ...) mapped from
 * OSM tourism=* values. Only categories actually recorded in OSM are used.
 */
final class AccommodationCategories
{
    public const string CATEGORY_HOTEL = 'hotel';
    public const string CATEGORY_HOSTEL = 'hostel';
    public const string CATEGORY_GUEST_HOUSE = 'guest_house';
    public const string CATEGORY_APARTMENT = 'apartment';
    public const string CATEGORY_MOTEL = 'motel';
    public const string CATEGORY_CAMPING = 'camping';

    /** @var array<string, string> Kategorie => deutsche Bezeichnung */
    public const array LABELS = [
        self::CATEGORY_HOTEL => 'Hotel',
        self::CATEGORY_HOSTEL => 'Hostel',
        self::CATEGORY_GUEST_HOUSE => 'Pension',
        self::CATEGORY_APARTMENT => 'Ferienwohnung',
        self::CATEGORY_MOTEL => 'Motel',
        self::CATEGORY_CAMPING => 'Campingplatz',
    ];

    /** @var list<string> */
    public const array ALL = [
        self::CATEGORY_HOTEL,
        self::CATEGORY_HOSTEL,
        self::CATEGORY_GUEST_HOUSE,
        self::CATEGORY_APARTMENT,
        self::CATEGORY_MOTEL,
        self::CATEGORY_CAMPING,
    ];

    public static function isAccommodation(string $category): bool
    {
        return in_array($category, self::ALL, true);
    }
}
