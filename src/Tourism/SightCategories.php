<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * Interne Sehenswürdigkeits-Kategorien (aus OSM tourism=/historic=/natural=
 * importiert) mit deutschen Bezeichnungen für Karte und Auflistung. Nur
 * Kategorien, die tatsächlich in OSM erfasst sind.
 */
final class SightCategories
{
    public const string CATEGORY_SIGHT = 'sight';
    public const string CATEGORY_MUSEUM = 'museum';
    public const string CATEGORY_CASTLE = 'castle';
    public const string CATEGORY_MONUMENT = 'monument';
    public const string CATEGORY_VIEWPOINT = 'viewpoint';
    public const string CATEGORY_ZOO = 'zoo';
    public const string CATEGORY_BEACH = 'beach';
    public const string CATEGORY_THEME_PARK = 'theme_park';

    /** @var array<string, string> Kategorie => deutsche Bezeichnung */
    public const array LABELS = [
        self::CATEGORY_SIGHT => 'Sehenswürdigkeit',
        self::CATEGORY_MUSEUM => 'Museum',
        self::CATEGORY_CASTLE => 'Schloss',
        self::CATEGORY_MONUMENT => 'Denkmal',
        self::CATEGORY_VIEWPOINT => 'Aussichtspunkt',
        self::CATEGORY_ZOO => 'Zoo',
        self::CATEGORY_BEACH => 'Strand',
        self::CATEGORY_THEME_PARK => 'Freizeitpark',
    ];

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::LABELS);
    }
}
