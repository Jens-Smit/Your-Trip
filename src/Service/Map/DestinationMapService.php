<?php

declare(strict_types=1);

namespace App\Service\Map;

use App\Entity\Destination;
use App\Geo\TextNormalizer;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Builds the marker payload for the public destination overview maps
 * (start page and destinations page). Only destinations with usable
 * coordinates appear on the map.
 */
final class DestinationMapService
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly TextNormalizer $textNormalizer,
    ) {
    }

    /**
     * @param list<Destination> $destinations
     *
     * @return list<array{slug: string, name: string, country: string, tagline: string, lat: float, lon: float, detailUrl: string}>
     */
    public function buildMarkers(array $destinations): array
    {
        $markers = [];
        foreach ($destinations as $destination) {
            $lat = $destination->getLatitude();
            $lon = $destination->getLongitude();
            if ($lat === null || $lon === null) {
                continue;
            }

            $markers[] = [
                'slug' => $destination->getSlug(),
                'name' => $destination->getName(),
                'country' => $this->displayCountry($destination),
                'tagline' => $destination->getTagline(),
                'lat' => $lat,
                'lon' => $lon,
                'detailUrl' => $this->urlGenerator->generate('app_destination_show', ['slug' => $destination->getSlug()]),
            ];
        }

        return $markers;
    }

    /**
     * Slug-based country display names matching the country filter dropdown
     * on the destinations page, used for the client-side card filter.
     *
     * @param list<Destination> $destinations
     *
     * @return array<string, string>
     */
    public function countryKeys(array $destinations): array
    {
        $keys = [];
        foreach ($destinations as $destination) {
            $keys[$destination->getSlug()] = $this->displayCountry($destination);
        }

        return $keys;
    }

    private function displayCountry(Destination $destination): string
    {
        return $this->textNormalizer->countryDisplayName($destination->getCountry());
    }
}
