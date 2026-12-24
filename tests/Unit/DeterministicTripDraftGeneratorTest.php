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

    public function testFollowsFixedDailyPattern(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);
        $request = new TripPlanningRequest();
        $request->startDate = new \DateTimeImmutable('2026-06-01');
        $request->endDate = new \DateTimeImmutable('2026-06-02');

        $generator = new DeterministicTripDraftGenerator();
        $draft = $generator->generate($destination, $request, $places);

        $firstDay = $draft->days[0]->activities;
        self::assertStringStartsWith('Ankunft & erster Eindruck: ', $firstDay[0]->title);
        self::assertSame(600, $firstDay[0]->startMinutes);

        $titles = array_map(static fn ($activity) => $activity->title, $draft->days[0]->activities);
        self::assertStringStartsWith('Morgens – Sehenswuerdigkeit: ', $titles[1]);
        self::assertStringStartsWith('Mittags – Kulinarik & Staerkung: ', $titles[2]);
        self::assertStringStartsWith('Nachmittags – Aktivitaet & Entdeckung: ', $titles[3]);
        self::assertStringStartsWith('Abends – Entspannung & Ausklang: ', $titles[4]);

        $lastDay = $draft->days[1]->activities;
        $departure = $lastDay[count($lastDay) - 1];
        self::assertStringStartsWith('Abreise & Abschied: ', $departure->title);
        self::assertSame(1020, $departure->startMinutes);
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
