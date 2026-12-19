<?php

declare(strict_types=1);

namespace App\Geo;

/**
 * Normalizes German text for search and display: umlaut-insensitive
 * matching (ä/ae, ö/oe, ü/ue, ß/ss) and consistent country names
 * (ISO code vs. full name).
 */
final class TextNormalizer
{
    /**
     * ISO 3166-1 alpha-2 => German country name for the countries that
     * appear in the European destination data.
     */
    private const array COUNTRY_NAMES = [
        'AD' => 'Andorra',
        'AL' => 'Albanien',
        'AT' => 'Österreich',
        'BA' => 'Bosnien und Herzegowina',
        'BE' => 'Belgien',
        'BG' => 'Bulgarien',
        'BY' => 'Belarus',
        'CH' => 'Schweiz',
        'CZ' => 'Tschechien',
        'DE' => 'Deutschland',
        'DK' => 'Dänemark',
        'EE' => 'Estland',
        'ES' => 'Spanien',
        'FI' => 'Finnland',
        'FR' => 'Frankreich',
        'GB' => 'Vereinigtes Königreich',
        'GR' => 'Griechenland',
        'HR' => 'Kroatien',
        'HU' => 'Ungarn',
        'IE' => 'Irland',
        'IS' => 'Island',
        'IT' => 'Italien',
        'LI' => 'Liechtenstein',
        'LT' => 'Litauen',
        'LU' => 'Luxemburg',
        'LV' => 'Lettland',
        'MC' => 'Monaco',
        'MD' => 'Moldau',
        'ME' => 'Montenegro',
        'MK' => 'Nordmazedonien',
        'MT' => 'Malta',
        'NL' => 'Niederlande',
        'NO' => 'Norwegen',
        'PL' => 'Polen',
        'PT' => 'Portugal',
        'RO' => 'Rumänien',
        'RS' => 'Serbien',
        'RU' => 'Russland',
        'SE' => 'Schweden',
        'SI' => 'Slowenien',
        'SK' => 'Slowakei',
        'SM' => 'San Marino',
        'TR' => 'Türkei',
        'UA' => 'Ukraine',
        'VA' => 'Vatikanstadt',
        'XK' => 'Kosovo',
    ];

    /**
     * Lowercases and replaces German umlauts with their ASCII
     * transcriptions so that "München", "Muenchen" and "munchen"
     * all normalize to the same search key.
     */
    public function normalizeSearchKey(string $value): string
    {
        $value = mb_strtolower(trim($value));

        return strtr($value, [
            'ä' => 'ae',
            'ö' => 'oe',
            'ü' => 'ue',
            'ß' => 'ss',
            'à' => 'a',
            'á' => 'a',
            'â' => 'a',
            'è' => 'e',
            'é' => 'e',
            'ê' => 'e',
            'ì' => 'i',
            'í' => 'i',
            'î' => 'i',
            'ò' => 'o',
            'ó' => 'o',
            'ô' => 'o',
            'ù' => 'u',
            'ú' => 'u',
            'û' => 'u',
            'ç' => 'c',
            'ñ' => 'n',
            'ã' => 'a',
            'õ' => 'o',
        ]);
    }

    /**
     * Returns the display name for a country given either its ISO code
     * ("DE") or an already-plain name ("Deutschland"). Unknown values
     * are returned unchanged.
     */
    public function countryDisplayName(string $isoOrName): string
    {
        $value = trim($isoOrName);
        if ($value === '') {
            return $value;
        }

        $upper = mb_strtoupper($value);
        if (strlen($upper) === 2 && isset(self::COUNTRY_NAMES[$upper])) {
            return self::COUNTRY_NAMES[$upper];
        }

        return $value;
    }

    /**
     * Returns the ISO code for a country given either its ISO code or
     * its German display name. Returns null when no match is known.
     */
    public function countryIsoCode(string $isoOrName): ?string
    {
        $value = trim($isoOrName);
        if ($value === '') {
            return null;
        }

        $upper = mb_strtoupper($value);
        if (strlen($upper) === 2 && isset(self::COUNTRY_NAMES[$upper])) {
            return $upper;
        }

        $searchKey = $this->normalizeSearchKey($value);
        foreach (self::COUNTRY_NAMES as $iso => $name) {
            if ($this->normalizeSearchKey($name) === $searchKey) {
                return $iso;
            }
        }

        return null;
    }

    /**
     * @return array<string, string> ISO code => German display name
     */
    public function countryMap(): array
    {
        return self::COUNTRY_NAMES;
    }
}
