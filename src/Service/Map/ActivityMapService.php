<?php

declare(strict_types=1);

namespace App\Service\Map;

use App\Entity\Activity;
use App\Entity\User;
use App\Repository\ActivityLikeRepository;
use App\Tourism\ActivityCategories;
use App\Tourism\ActivityCategoryIcons;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * SR-5: builds the marker payload for the activity Leaflet map. Only
 * activities with coordinates are mapped; each marker carries its
 * category color, like counter, like state of the current user and a
 * detail link for the popup. Maps are capped at 300 best-ranked markers.
 */
final class ActivityMapService
{
    public const int MARKER_CAP = 300;

    public function __construct(
        private readonly ActivityLikeRepository $activityLikeRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    /**
     * @param list<Activity> $activities must already be ranked
     *
     * @return list<array{id: int, lat: float, lon: float, name: string, category: string, categoryLabel: string, color: string, likeCount: int, liked: bool, detailUrl: string}>
     */
    public function buildMarkers(array $activities, ?User $viewer): array
    {
        $likedIds = $viewer !== null
            ? $this->activityLikeRepository->findLikedActivityIds($viewer, $activities)
            : [];

        $markers = [];
        foreach ($activities as $activity) {
            $id = $activity->getId();
            if ($id === null) {
                continue;
            }

            $markers[] = [
                'id' => $id,
                'lat' => $activity->getLatitude(),
                'lon' => $activity->getLongitude(),
                'name' => $activity->getName(),
                'category' => $activity->getCategory(),
                'categoryLabel' => ActivityCategories::label($activity->getCategory()),
                'color' => ActivityCategoryIcons::color($activity->getCategory()),
                'likeCount' => $activity->getLikeCount(),
                'liked' => isset($likedIds[$id]),
                'detailUrl' => $this->urlGenerator->generate('app_activity_show', ['id' => $id]),
            ];

            if (count($markers) >= self::MARKER_CAP) {
                break;
            }
        }

        return $markers;
    }
}
