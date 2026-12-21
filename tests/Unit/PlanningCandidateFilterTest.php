<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\PlanningCandidateFilter;
use App\Dto\TripPlanningRequest;
use App\Entity\Activity;
use App\Entity\Destination;
use App\Entity\Place;
use App\Tourism\ActivityCategories;
use PHPUnit\Framework\TestCase;

final class PlanningCandidateFilterTest extends TestCase
{
    public function testInterestsBoostMatchingCategoriesOverCloserNonMatching(): void
    {
        $destination = $this->destination(50.0, 10.0);
        $matching = $this->place('museum-match', 'museum', 50.20, 10.20);
        $nearButUnmatched = $this->place('near-district', 'district', 50.01, 10.01);

        $request = new TripPlanningRequest();
        $request->interests = ['culture'];

        $filter = new PlanningCandidateFilter(new DistanceCalculator(), 10, 10);
        $result = $filter->filter($destination, $request, [$nearButUnmatched, $matching], []);

        self::assertSame($matching, $result['places'][0]);
        self::assertSame($nearButUnmatched, $result['places'][1]);
    }

    public function testDistanceSortsCandidatesWithEqualInterest(): void
    {
        $destination = $this->destination(50.0, 10.0);
        $far = $this->place('far', 'museum', 50.30, 10.30);
        $near = $this->place('near', 'museum', 50.01, 10.01);

        $request = new TripPlanningRequest();
        $request->interests = ['culture'];

        $filter = new PlanningCandidateFilter(new DistanceCalculator(), 10, 10);
        $result = $filter->filter($destination, $request, [$far, $near], []);

        self::assertSame('near', $result['places'][0]->getSlug());
        self::assertSame('far', $result['places'][1]->getSlug());
    }

    public function testCapsAreEnforced(): void
    {
        $destination = $this->destination(50.0, 10.0);
        $places = [];
        for ($i = 0; $i < 50; ++$i) {
            $places[] = $this->place(sprintf('place-%d', $i), 'sight', 50.0 + $i * 0.001, 10.0);
        }
        $activities = [];
        for ($i = 0; $i < 30; ++$i) {
            $activities[] = $this->activity(sprintf('activity-%d', $i), ActivityCategories::OTHER, 50.0 + $i * 0.001, 10.0);
        }

        $filter = new PlanningCandidateFilter(new DistanceCalculator(), 5, 3);
        $result = $filter->filter($destination, new TripPlanningRequest(), $places, $activities);

        self::assertCount(5, $result['places']);
        self::assertCount(3, $result['activities']);
    }

    public function testActivityInterestBoostApplies(): void
    {
        $destination = $this->destination(50.0, 10.0);
        $hiking = $this->activity('hike', ActivityCategories::HIKING, 50.30, 10.30);
        $other = $this->activity('other', ActivityCategories::OTHER, 50.01, 10.01);

        $request = new TripPlanningRequest();
        $request->interests = ['nature'];

        $filter = new PlanningCandidateFilter(new DistanceCalculator(), 10, 10);
        $result = $filter->filter($destination, $request, [], [$other, $hiking]);

        self::assertSame('hike', $result['activities'][0]->getName());
    }

    public function testMissingDestinationCoordinatesFallBackToInputOrderAndCaps(): void
    {
        $destination = new Destination('no-coords', 'Nirgendwo', 'DE', 'Tagline', 'Beschreibung', '', 3);
        $first = $this->place('first', 'sight', 1.0, 1.0);
        $second = $this->place('second', 'museum', 2.0, 2.0);

        $filter = new PlanningCandidateFilter(new DistanceCalculator(), 1, 1);
        $result = $filter->filter($destination, new TripPlanningRequest(), [$first, $second], []);

        self::assertSame([$first], $result['places']);
    }

    private function destination(float $latitude, float $longitude): Destination
    {
        $destination = new Destination('center', 'Zentrum', 'DE', 'Tagline', 'Beschreibung', '', 3);
        $destination->setCoordinates($latitude, $longitude);
        $destination->setPublished(true);

        return $destination;
    }

    private function place(string $slug, string $category, float $latitude, float $longitude): Place
    {
        return new Place($this->destination(50.0, 10.0), $slug, $slug, $category, 'Testbeschreibung.', $latitude, $longitude);
    }

    private function activity(string $name, string $category, float $latitude, float $longitude): Activity
    {
        return new Activity($this->destination(50.0, 10.0), $name, $category, $latitude, $longitude, 'osm-n-'.$name);
    }
}
