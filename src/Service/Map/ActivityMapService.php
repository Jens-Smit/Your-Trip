<?php

declare(strict_types=1);

namespace App\Service\Map;

use App\Entity\Accommodation;
use App\Entity\Activity;
use App\Entity\Destination;
use App\Entity\Place;
use App\Entity\User;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityLikeRepository;
use App\Repository\PlaceRepository;
use App\Tourism\ActivityCategories;
use App\Tourism\ActivityCategoryIcons;
use App\Tourism\GastronomyCategories;
use App\Tourism\SightCategories;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * SR-5: builds the marker payload for the Leaflet maps. Activity maps show
 * activities with coordinates; destination maps additionally show all
 * sights, accommodations and gastronomy places. Each marker carries its
 * kind, category color, emoji, like state of the current user and an
 * optional detail link for the popup.
 */
final class ActivityMapService
{
    public const int MARKER_CAP = 300;
    private const int PLACE_LIMIT = 500;

    public function __construct(
        private readonly ActivityLikeRepository $activityLikeRepository,
        private readonly PlaceRepository $placeRepository,
        private readonly AccommodationRepository $accommodationRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @param list<Activity> $activities must already be ranked
     *
     * @return list<array{id: ?int, lat: float, lon: float, name: string, kind: string, category: string, categoryLabel: string, kindLabel: string, color: string, emoji: string, likeCount: int, liked: bool, detailUrl: ?string}>
     */
    public function buildMarkers(array $activities, ?User $viewer): array
    {
        $likedIds = $viewer !== null
            ? $this->activityLikeRepository->findLikedActivityIds($viewer, $activities)
            : [];

        $markers = [];
        foreach ($activities as $activity) {
            $id = $activity->getId();
            $category = $activity->getCategory();

            $markers[] = [
                'id' => $id,
                'lat' => $activity->getLatitude(),
                'lon' => $activity->getLongitude(),
                'name' => $activity->getName(),
                'kind' => 'activity',
                'category' => $category,
                'categoryLabel' => ActivityCategories::label($category),
                'kindLabel' => 'Aktivität',
                'color' => ActivityCategoryIcons::color($category),
                'emoji' => ActivityCategoryIcons::emoji($category),
                'likeCount' => $activity->getLikeCount(),
                'liked' => $id !== null && isset($likedIds[$id]),
                'detailUrl' => $id !== null
                    ? $this->urlGenerator->generate('app_activity_show', ['id' => $id])
                    : null,
            ];

            if (count($markers) >= self::MARKER_CAP) {
                break;
            }
        }

        return $markers;
    }

    /**
     * Destination map: activities plus all sights, accommodations and
     * gastronomy places of the destination.
     *
     * @param list<Activity> $activities must already be ranked
     *
     * @return list<array{id: ?int, lat: float, lon: float, name: string, kind: string, category: string, categoryLabel: string, kindLabel: string, color: string, emoji: string, likeCount: int, liked: bool, detailUrl: ?string}>
     */
    public function buildDestinationMarkers(Destination $destination, array $activities, ?User $viewer): array
    {
        $markers = $this->buildMarkers($activities, $viewer);

        foreach ($this->placeRepository->findByDestinationAndCategories($destination, SightCategories::all(), self::PLACE_LIMIT) as $place) {
            $markers[] = $this->placeMarker($place, 'sight', 'Sehenswürdigkeit', SightCategories::LABELS[$place->getCategory()] ?? 'Sehenswürdigkeit', '📸');
        }

        foreach ($this->placeRepository->findByDestinationAndCategories($destination, GastronomyCategories::all(), self::PLACE_LIMIT) as $place) {
            $markers[] = $this->placeMarker($place, 'gastronomy', 'Gastronomie', GastronomyCategories::LABELS[$place->getCategory()] ?? 'Gastronomie', '🍽️');
        }

        foreach ($this->accommodationRepository->findByDestinationOrderedByName($destination) as $accommodation) {
            \assert($accommodation instanceof Accommodation);
            $markers[] = [
                'id' => null,
                'lat' => $accommodation->getLatitude(),
                'lon' => $accommodation->getLongitude(),
                'name' => $accommodation->getName(),
                'kind' => 'accommodation',
                'category' => $accommodation->getType(),
                'categoryLabel' => \App\Tourism\AccommodationCategories::LABELS[$accommodation->getType()] ?? 'Unterkunft',
                'kindLabel' => 'Unterkunft',
                'color' => '#2a7f62',
                'emoji' => '🏨',
                'likeCount' => 0,
                'liked' => false,
                'detailUrl' => null,
            ];
        }

        return $markers;
    }

    /**
     * @return array{id: ?int, lat: float, lon: float, name: string, kind: string, category: string, categoryLabel: string, kindLabel: string, color: string, emoji: string, likeCount: int, liked: bool, detailUrl: ?string}
     */
    private function placeMarker(Place $place, string $kind, string $kindLabel, string $categoryLabel, string $emoji): array
    {
        return [
            'id' => $place->getId(),
            'lat' => $place->getLatitude(),
            'lon' => $place->getLongitude(),
            'name' => $place->getName(),
            'kind' => $kind,
            'category' => $place->getCategory(),
            'categoryLabel' => $categoryLabel,
            'kindLabel' => $kindLabel,
            'color' => '#1d3557',
            'emoji' => $emoji,
            'likeCount' => 0,
            'liked' => false,
            'detailUrl' => $this->urlGenerator->generate('app_place_show', ['slug' => $place->getSlug()]),
        ];
    }
}
