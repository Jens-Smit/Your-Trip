<?php

declare(strict_types=1);

namespace App\Media\Contract;

use App\Media\Dto\LicensedImage;

/**
 * Port for freely licensed images of a destination. Implementations wrap
 * open media APIs and must return the license and attribution together
 * with the image URL.
 *
 * The lookup chain (P18 file title of the destination's flagship place,
 * P18 file title of the destination entity, Commons geosearch around the
 * destination coordinates, Commons category, text search as last resort)
 * is deterministic: every strategy either returns a licensed image or null.
 */
interface DestinationImageGatewayInterface
{
    /**
     * Text-based fallback search (previous behaviour, kept as last resort).
     */
    public function findImage(string $destinationName, string $country): ?LicensedImage;

    /**
     * Resolves a concrete file title (e.g. a Wikidata P18 value) on
     * Wikimedia Commons including license and attribution metadata.
     */
    public function findImageByFileTitle(string $fileTitle): ?LicensedImage;

    /**
     * Geo search: freely licensed images around the given coordinates.
     */
    public function findImageByCoordinates(float $latitude, float $longitude): ?LicensedImage;

    /**
     * Images inside a Wikimedia Commons category (e.g. from Wikidata P373).
     */
    public function findImageByCommonsCategory(string $category): ?LicensedImage;
}
