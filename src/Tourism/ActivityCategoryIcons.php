<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * SR-5: fixed color per activity category for the Leaflet map markers,
 * in the same order as ActivityCategories::LABELS (single source of truth
 * for the visual mapping).
 */
final class ActivityCategoryIcons
{
    /** @var array<string, string> category => hex color */
    public const array COLORS = [
        ActivityCategories::TOUR => '#1d3557',
        ActivityCategories::THEME_PARK => '#b0413e',
        ActivityCategories::WATER_SPORTS => '#2a7f62',
        ActivityCategories::HIKING => '#5b4a8a',
        ActivityCategories::SPORTS => '#d8912c',
        ActivityCategories::OTHER => '#6b7280',
    ];

    public static function color(string $category): string
    {
        return self::COLORS[$category] ?? self::COLORS[ActivityCategories::OTHER];
    }
}
