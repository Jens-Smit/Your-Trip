<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Entity\Accommodation;
use App\Entity\Place;
use App\Entity\Trip;
use App\Tourism\AccommodationCategories;
use App\Tourism\GastronomyCategories;

/**
 * RI-1: validates that a recommended element may be taken over into a trip
 * plan. Meals reference a Place (gastronomy import), lodging references an
 * Accommodation (OSM tourism import); both must belong to the trip
 * destination and carry the expected category/type.
 */
final class PlannedPlaceValidator
{
    /**
     * @throws \InvalidArgumentException when the place must not be planned
     */
    public function assertValidMealPlace(Trip $trip, Place $place): void
    {
        $this->assertBelongsToTripDestination($trip, $place->getDestination(), 'Dieser Ort gehoert nicht zum Reiseziel.');

        if (!$place->isPublished()) {
            throw new \InvalidArgumentException('Dieser Ort ist nicht verfuegbar.');
        }

        if (!in_array($place->getCategory(), GastronomyCategories::all(), true)) {
            throw new \InvalidArgumentException('Dieser Ort ist keine Gastronomie-Empfehlung.');
        }
    }

    /**
     * @throws \InvalidArgumentException when the accommodation must not be planned
     */
    public function assertValidLodgingAccommodation(Trip $trip, Accommodation $accommodation): void
    {
        $this->assertBelongsToTripDestination($trip, $accommodation->getDestination(), 'Diese Unterkunft gehoert nicht zum Reiseziel.');

        if (!in_array($accommodation->getType(), AccommodationCategories::ALL, true)) {
            throw new \InvalidArgumentException('Diese Unterkunft hat eine ungueltige Kategorie.');
        }
    }

    private function assertBelongsToTripDestination(Trip $trip, \App\Entity\Destination $destination, string $message): void
    {
        $tripDestination = $trip->getDestination();

        if ($tripDestination === null || $tripDestination->getId() !== $destination->getId()) {
            throw new \InvalidArgumentException($message);
        }
    }
}
