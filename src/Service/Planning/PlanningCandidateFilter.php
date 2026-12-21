<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripPlanningRequest;
use App\Entity\Activity;
use App\Entity\Destination;
use App\Entity\Place;
use App\Service\Geo\DistanceCalculator;
use App\Tourism\ActivityCategories;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * P1: Relevanzfilter fuer den KI-Planungs-Prompt. Statt alle Places und
 * Activities ungefiltert in den Prompt zu geben, werden Kandidaten nach
 * den Interessen des Nutzers (Kategorie-Mapping), der Entfernung vom
 * Zielzentrum (gewichtet nach Mobilitaet) bewertet und auf konfigurierbare
 * Obergrenzen begrenzt. Der Filter ist rein deterministisch; erfunden wird
 * nichts - nicht referenzierbare Objekte fallen vorher schon raus.
 */
final class PlanningCandidateFilter
{
    /** @var array<string, list<string>> */
    private const array INTEREST_PLACE_CATEGORIES = [
        'beach' => ['beach'],
        'nature' => ['viewpoint', 'beach', 'zoo'],
        'culture' => ['museum', 'castle', 'monument', 'sight'],
        'history' => ['castle', 'monument', 'museum'],
        'food' => ['restaurant', 'cafe', 'biergarten', 'pub', 'bar'],
        'adventure' => ['theme_park'],
        'family' => ['theme_park', 'zoo', 'beach'],
        'nightlife' => ['bar', 'pub'],
        'wellness' => [],
        'shopping' => [],
    ];

    /** @var array<string, list<string>> */
    private const array INTEREST_ACTIVITY_CATEGORIES = [
        'beach' => [ActivityCategories::WATER_SPORTS],
        'nature' => [ActivityCategories::HIKING],
        'culture' => [ActivityCategories::TOUR],
        'adventure' => [ActivityCategories::THEME_PARK, ActivityCategories::WATER_SPORTS],
        'family' => [ActivityCategories::THEME_PARK],
        'sport' => [ActivityCategories::SPORTS],
        'history' => [ActivityCategories::TOUR],
        'food' => [],
        'nightlife' => [],
        'wellness' => [],
        'shopping' => [],
    ];

    /** @var array<string, float> Entfernungs-Gewicht je Mobilitaet */
    private const array MOBILITY_DISTANCE_WEIGHTS = [
        TripPlanningRequest::MOBILITY_WALK => 1.0,
        TripPlanningRequest::MOBILITY_BIKE => 0.6,
        TripPlanningRequest::MOBILITY_PUBLIC => 0.5,
        TripPlanningRequest::MOBILITY_CAR => 0.25,
    ];

    public function __construct(
        private readonly DistanceCalculator $distanceCalculator,
        #[Autowire(param: 'app.planning.max_places_in_prompt')]
        private readonly int $maxPlaces = 40,
        #[Autowire(param: 'app.planning.max_activities_in_prompt')]
        private readonly int $maxActivities = 20,
    ) {
    }

    /**
     * @param list<Place>     $places
     * @param list<Activity> $activities
     *
     * @return array{places: list<Place>, activities: list<Activity>}
     */
    public function filter(Destination $destination, TripPlanningRequest $request, array $places, array $activities): array
    {
        $latitude = $destination->getLatitude();
        $longitude = $destination->getLongitude();
        $distanceWeight = self::MOBILITY_DISTANCE_WEIGHTS[$request->mobility] ?? 0.5;

        if ($latitude === null || $longitude === null) {
            return [
                'places' => array_slice($places, 0, $this->maxPlaces),
                'activities' => array_slice($activities, 0, $this->maxActivities),
            ];
        }

        $placeCategories = $this->matchedCategories(self::INTEREST_PLACE_CATEGORIES, $request->interests);
        $activityCategories = $this->matchedCategories(self::INTEREST_ACTIVITY_CATEGORIES, $request->interests);

        /** @var list<array{item: Place, score: float, distance: float, index: int}> $scoredPlaces */
        $scoredPlaces = [];
        foreach ($places as $index => $place) {
            $distanceKm = $this->placeDistance($place, $latitude, $longitude);
            $interestBoost = \in_array($place->getCategory(), $placeCategories, true) ? 100.0 : 0.0;
            $scoredPlaces[] = [
                'item' => $place,
                'score' => $interestBoost - $distanceKm * $distanceWeight,
                'distance' => $distanceKm,
                'index' => $index,
            ];
        }

        /** @var list<array{item: Activity, score: float, distance: float, index: int}> $scoredActivities */
        $scoredActivities = [];
        foreach ($activities as $index => $activity) {
            $distanceKm = $this->activityDistance($activity, $latitude, $longitude);
            $interestBoost = \in_array($activity->getCategory(), $activityCategories, true) ? 100.0 : 0.0;
            $scoredActivities[] = [
                'item' => $activity,
                'score' => $interestBoost - $distanceKm * $distanceWeight,
                'distance' => $distanceKm,
                'index' => $index,
            ];
        }

        return [
            'places' => $this->top($scoredPlaces, $this->maxPlaces),
            'activities' => $this->top($scoredActivities, $this->maxActivities),
        ];
    }

    /**
     * @param array<string, list<string>> $map
     * @param list<string> $interests
     *
     * @return list<string>
     */
    private function matchedCategories(array $map, array $interests): array
    {
        $categories = [];
        foreach ($interests as $interest) {
            foreach ($map[$interest] ?? [] as $category) {
                $categories[] = $category;
            }
        }

        return array_values(array_unique($categories));
    }

    private function placeDistance(Place $place, float $latitude, float $longitude): float
    {
        return $this->distanceCalculator->distance($latitude, $longitude, $place->getLatitude(), $place->getLongitude());
    }

    private function activityDistance(Activity $activity, float $latitude, float $longitude): float
    {
        return $this->distanceCalculator->distance($latitude, $longitude, $activity->getLatitude(), $activity->getLongitude());
    }

    /**
     * Stabile Sortierung: Score absteigend, dann Distanz aufsteigend, dann
     * urspruenglicher Index (deterministisch fuer gleiche Kandidaten).
     *
     * @template T of object
     *
     * @param list<array{item: T, score: float, distance: float, index: int}> $scored
     *
     * @return list<T>
     */
    private function top(array $scored, int $limit): array
    {
        usort($scored, static function (array $a, array $b): int {
            return [$b['score'], $a['distance'], $a['index']]
                <=> [$a['score'], $b['distance'], $b['index']];
        });

        $result = [];
        foreach (array_slice($scored, 0, max(0, $limit)) as $entry) {
            $result[] = $entry['item'];
        }

        return $result;
    }
}
