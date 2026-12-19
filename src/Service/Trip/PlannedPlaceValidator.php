<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Entity\Place;
use App\Entity\Trip;
use App\Tourism\AccommodationCategories;
use App\Tourism\GastronomyCategories;

/**
 * RI-1: validates that a place may be taken over into a trip plan.
 * Referenced places must be published, belong to the trip destination and
 * carry the category expected for their plan element kind.
 */
final class PlannedPlaceValidator
{
    /**
     * @throws \InvalidArgumentException when the place must not be planned
     */
    public function assertValidMealPlace(Trip $trip, Place $place): void
    {
        $this->assertPublished($place);
        $this->assertBelongsToTripDestination($trip, $place);

        if (!in_array($place->getCategory(), GastronomyCategories::all(), true)) {
            throw new \InvalidArgumentException('Dieser Ort ist keine Gastronomie-Empfehlung.');
        }
    }

    /**
     * @throws \InvalidArgumentException when the place must not be planned
     */
    public function assertValidLodgingPlace(Trip $trip, Place $place): void
    {
        $this->assertPublished($place);
        $this->assertBelongsToTripDestination($trip, $place);

        if (!AccommodationCategories::isAccommodation($place->getCategory())) {
            throw new \InvalidArgumentException('Dieser Ort ist keine Unterkunft.');
        }
    }

    private function assertPublished(Place $place): void
    {
        if (!$place->isPublished()) {
            throw new \InvalidArgumentException('Dieser Ort ist nicht verfuegbar.');
        }
    }

    private function assertBelongsToTripDestination(Trip $trip, Place $place): void
    {
        $destination = $trip->getDestination();

        if ($destination === null || $destination->getId() !== $place->getDestination()->getId()) {
            throw new \InvalidArgumentException('Dieser Ort gehoert nicht zum Reiseziel.');
        }
    }
}
