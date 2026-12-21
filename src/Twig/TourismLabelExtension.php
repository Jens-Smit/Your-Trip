<?php

declare(strict_types=1);

namespace App\Twig;

use App\Tourism\AccommodationCategories;
use App\Tourism\GastronomyCategories;
use App\Tourism\SightCategories;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Übersetzt interne Tourismus-Kategorien (aus OSM importiert) in deutsche,
 * treffende Bezeichnungen für die Darstellung.
 */
final class TourismLabelExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('accommodation_label', [$this, 'accommodationLabel']),
            new TwigFilter('gastronomy_label', [$this, 'gastronomyLabel']),
            new TwigFilter('sight_label', [$this, 'sightLabel']),
            new TwigFilter('place_label', [$this, 'placeLabel']),
        ];
    }

    public function accommodationLabel(string $type): string
    {
        return AccommodationCategories::LABELS[$type] ?? ucfirst($type);
    }

    public function gastronomyLabel(string $category): string
    {
        return GastronomyCategories::LABELS[$category] ?? ucfirst($category);
    }

    public function sightLabel(string $category): string
    {
        return SightCategories::LABELS[$category] ?? ucfirst($category);
    }

    public function placeLabel(string $category): string
    {
        return SightCategories::LABELS[$category]
            ?? GastronomyCategories::LABELS[$category]
            ?? ucfirst($category);
    }
}
