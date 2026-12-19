<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * Internal activity categories with German labels. Single source of truth
 * for category constants and their presentation labels, so templates and
 * controllers do not duplicate the mapping.
 */
final class ActivityCategories
{
    public const string TOUR = 'tour';
    public const string THEME_PARK = 'theme_park';
    public const string WATER_SPORTS = 'water_sports';
    public const string HIKING = 'hiking';
    public const string SPORTS = 'sports';
    public const string OTHER = 'other';

    /** @var array<string, string> */
    public const array LABELS = [
        self::TOUR => 'Tour',
        self::THEME_PARK => 'Freizeitpark',
        self::WATER_SPORTS => 'Wassersport',
        self::HIKING => 'Wandern',
        self::SPORTS => 'Sport',
        self::OTHER => 'Sonstiges',
    ];

    /** @return array<string, string> category => label */
    public static function labels(): array
    {
        return self::LABELS;
    }

    public static function label(string $category): string
    {
        return self::LABELS[$category] ?? $category;
    }

    /** @return list<string> */
    public static function all(): array
    {
        return array_keys(self::LABELS);
    }

    public static function isValid(string $category): bool
    {
        return isset(self::LABELS[$category]);
    }
}
