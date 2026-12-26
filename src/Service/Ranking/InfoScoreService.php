<?php

declare(strict_types=1);

namespace App\Service\Ranking;

use App\Entity\Activity;
use App\Entity\DataSource;
use App\Entity\Destination;

/**
 * Deterministic information-depth score (0-100), the secondary ranking
 * criterion after user likes. Purely rule based on the fields actually
 * available on the entities - no AI involved in scoring.
 */
final class InfoScoreService
{
    private const int WIKIPEDIA_SOURCE_POINTS = 10;
    private const int OSM_SOURCE_POINTS = 6;

    public function scoreActivity(Activity $activity): int
    {
        $score = 10; // coordinates are a mandatory field, always fulfilled

        $score += $this->descriptionLengthPoints($activity->getDescription());
        $score += $this->descriptionSourcePoints($activity->getDescriptionSourceKey());
        $score += $activity->getWebsite() !== null && $activity->getWebsite() !== '' ? 10 : 0;
        $score += $activity->getOpeningHours() !== null && $activity->getOpeningHours() !== '' ? 10 : 0;
        $score += $activity->getImageUrl() !== null && $activity->getImageUrl() !== '' ? 10 : 0;
        $score += $activity->getWikidataId() !== null && $activity->getWikidataId() !== '' ? 5 : 0;
        $score += $activity->getPhone() !== null && $activity->getPhone() !== '' ? 5 : 0;

        return max(0, min(100, $score));
    }

    public function scoreDestination(Destination $destination, ?int $activityCount = null): int
    {
        $score = $this->descriptionLengthPoints($destination->getDescription());
        $score += $this->destinationDescriptionSourcePoints($destination);
        $score += $destination->getImageUrl() !== null && $destination->getImageUrl() !== '' ? 10 : 0;
        $score += $destination->getBestSeason() !== '' ? 10 : 0;
        $score += $destination->getWikidataId() !== null && $destination->getWikidataId() !== '' ? 5 : 0;
        $score += $destination->getWebsite() !== null && $destination->getWebsite() !== '' ? 5 : 0;
        $score += min(10, count($destination->getPlaces()) * 2);
        $score += min(10, ($activityCount ?? 0) * 2);

        return max(0, min(100, $score));
    }

    private function descriptionLengthPoints(?string $description): int
    {
        $length = mb_strlen(trim((string) $description));

        return match (true) {
            $length === 0 => 0,
            $length < 100 => 5,
            $length <= 300 => 15,
            $length <= 600 => 25,
            default => 40,
        };
    }

    private function descriptionSourcePoints(?string $sourceKey): int
    {
        return match ($sourceKey) {
            DataSource::WIKIPEDIA => self::WIKIPEDIA_SOURCE_POINTS,
            DataSource::WIKIDATA, DataSource::OPENSTREETMAP => self::OSM_SOURCE_POINTS,
            default => 0,
        };
    }

    private function destinationDescriptionSourcePoints(Destination $destination): int
    {
        $key = $destination->getDescriptionDataSource()?->getKey();

        return match ($key) {
            DataSource::WIKIPEDIA => self::WIKIPEDIA_SOURCE_POINTS,
            DataSource::WIKIDATA, DataSource::OPENSTREETMAP => self::OSM_SOURCE_POINTS,
            default => 0,
        };
    }
}
