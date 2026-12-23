<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Service\Planning\DeterministicTripDraftGenerator;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

final class DeterministicTripDraftGeneratorTest extends TestCase
{
    public function testGeneratesOneDayPerRequestedDay(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);
        $request = new TripPlanningRequest();
        $request->startDate = new \DateTimeImmutable('2026-06-01');
        $request->endDate = new \DateTimeImmutable('2026-06-04');

        $generator = new DeterministicTripDraftGenerator();
        $draft = $generator->generate($destination, $request, $places);

        self::assertCount(4, $draft->days);
        self::assertSame('Reiseentwurf fuer Lissabon mit 4 Tag(en) auf Basis der bekannten Orte (ohne KI erstellt).', $draft->summary);

        foreach ($draft->days as $day) {
            self::assertNotSame([], $day->activities);
            foreach ($day->activities as $activity) {
                self::assertNotSame('', $activity->title);
                self::assertGreaterThan(0, $activity->startMinutes);
                self::assertGreaterThan(0, $activity->durationMinutes);
                self::assertNotNull($activity->placeSlug);
            }
        }
    }

    public function testGeneratesEmptyDaysWithoutPlaces(): void
    {
        $destination = new Destination('leer', 'Leer', 'Land', 't', 'd', 's', 2);
        $request = new TripPlanningRequest();

        $generator = new DeterministicTripDraftGenerator();
        $draft = $generator->generate($destination, $request, []);

        self::assertCount(1, $draft->days);
        self::assertSame([], $draft->days[0]->activities);
    }
}
