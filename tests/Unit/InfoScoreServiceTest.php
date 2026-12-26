<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Activity;
use App\Entity\Destination;
use App\Service\Ranking\InfoScoreService;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

final class InfoScoreServiceTest extends TestCase
{
    private InfoScoreService $service;

    protected function setUp(): void
    {
        $this->service = new InfoScoreService();
    }

    public function testMinimalActivityScoresCoordinatesOnly(): void
    {
        $activity = new Activity(TestDestinationFactory::destination(), 'Kajak', Activity::CATEGORY_WATER_SPORTS, 38.7, -9.1);

        self::assertSame(10, $this->service->scoreActivity($activity));
    }

    public function testFullyEnrichedActivityReachesExpectedScore(): void
    {
        $activity = new Activity(TestDestinationFactory::destination(), 'Kajak', Activity::CATEGORY_WATER_SPORTS, 38.7, -9.1);
        $activity->setDescription(str_repeat('Ausführliche Beschreibung. ', 30));
        $activity->setDescriptionSourceKey('wikipedia');
        $activity->setWebsite('https://example.com');
        $activity->setOpeningHours('Mo-Sa 9-18');
        $activity->setImage('https://example.com/bild.jpg', 'Beispiel', 'CC0');
        $activity->setWikidataId('Q123');
        $activity->setPhone('+49 30 123456');

        // 10 coordinates + 40 description length + 10 wikipedia source
        // + 10 website + 10 opening hours + 10 image + 5 wikidata + 5 phone
        // = 100.
        self::assertSame(100, $this->service->scoreActivity($activity));
    }

    public function testPhoneAddsFivePoints(): void
    {
        $activity = new Activity(TestDestinationFactory::destination(), 'Kajak', Activity::CATEGORY_WATER_SPORTS, 38.7, -9.1);
        $activity->setPhone('+49 30 123456');

        self::assertSame(15, $this->service->scoreActivity($activity));
    }

    public function testDescriptionLengthIsStaggered(): void
    {
        $cases = [
            '' => 0,
            str_repeat('a', 99) => 5,
            str_repeat('a', 100) => 15,
            str_repeat('a', 301) => 25,
            str_repeat('a', 601) => 40,
        ];

        foreach ($cases as $description => $expectedPoints) {
            $activity = new Activity(TestDestinationFactory::destination(), 'X', Activity::CATEGORY_OTHER, 0.0, 0.0);
            $activity->setDescription($description);

            // 10 coordinate points on top of the description points.
            self::assertSame(10 + $expectedPoints, $this->service->scoreActivity($activity));
        }
    }

    public function testOsmDescriptionScoresLessThanWikipedia(): void
    {
        $wikipedia = new Activity(TestDestinationFactory::destination(), 'A', Activity::CATEGORY_OTHER, 0.0, 0.0);
        $wikipedia->setDescription(str_repeat('a', 601));
        $wikipedia->setDescriptionSourceKey('wikipedia');

        $osm = new Activity(TestDestinationFactory::destination(), 'A', Activity::CATEGORY_OTHER, 0.0, 0.0);
        $osm->setDescription(str_repeat('a', 601));
        $osm->setDescriptionSourceKey('openstreetmap');

        self::assertSame(60, $this->service->scoreActivity($wikipedia));
        self::assertSame(56, $this->service->scoreActivity($osm));
    }

    public function testDestinationScoreStaysWithinBounds(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setBestSeason('');

        $score = $this->service->scoreDestination($destination, 0);

        self::assertGreaterThanOrEqual(0, $score);
        self::assertLessThanOrEqual(100, $score);
    }

    public function testActivityCountContributesToDestinationScore(): void
    {
        $destination = TestDestinationFactory::destination();

        self::assertSame(
            $this->service->scoreDestination($destination, 0) + 10,
            $this->service->scoreDestination($destination, 5),
        );
    }
}
