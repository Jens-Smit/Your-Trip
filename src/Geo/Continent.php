<?php

declare(strict_types=1);

namespace App\Geo;

/**
 * ISO 3166-1 alpha-2 to continent mapping for the countries relevant to
 * YourTrip. Europe is the initial import scope; other continents can be
 * added by extending the map.
 */
final class Continent
{
    public final const EUROPE = 'EU';

    /** @var array<string, string> */
    private const array BY_COUNTRY = [
        'AL' => self::EUROPE, 'AD' => self::EUROPE, 'AT' => self::EUROPE, 'AX' => self::EUROPE,
        'BY' => self::EUROPE, 'BE' => self::EUROPE, 'BA' => self::EUROPE, 'BG' => self::EUROPE,
        'HR' => self::EUROPE, 'CY' => self::EUROPE, 'CZ' => self::EUROPE, 'DK' => self::EUROPE,
        'EE' => self::EUROPE, 'FO' => self::EUROPE, 'FI' => self::EUROPE, 'FR' => self::EUROPE,
        'DE' => self::EUROPE, 'GI' => self::EUROPE, 'GR' => self::EUROPE, 'GG' => self::EUROPE,
        'HU' => self::EUROPE, 'IS' => self::EUROPE, 'IE' => self::EUROPE, 'IM' => self::EUROPE,
        'IT' => self::EUROPE, 'JE' => self::EUROPE, 'LV' => self::EUROPE, 'LI' => self::EUROPE,
        'LT' => self::EUROPE, 'LU' => self::EUROPE, 'MT' => self::EUROPE, 'MD' => self::EUROPE,
        'MC' => self::EUROPE, 'ME' => self::EUROPE, 'NL' => self::EUROPE, 'MK' => self::EUROPE,
        'NO' => self::EUROPE, 'PL' => self::EUROPE, 'PT' => self::EUROPE, 'RO' => self::EUROPE,
        'RU' => self::EUROPE, 'SM' => self::EUROPE, 'RS' => self::EUROPE, 'SK' => self::EUROPE,
        'SI' => self::EUROPE, 'ES' => self::EUROPE, 'SJ' => self::EUROPE, 'SE' => self::EUROPE,
        'CH' => self::EUROPE, 'UA' => self::EUROPE, 'GB' => self::EUROPE, 'VA' => self::EUROPE,
        'XK' => self::EUROPE,
    ];

    public static function forCountry(string $isoCode): ?string
    {
        return self::BY_COUNTRY[strtoupper($isoCode)] ?? null;
    }

    public static function isEurope(string $isoCode): bool
    {
        return self::forCountry($isoCode) === self::EUROPE;
    }
}
