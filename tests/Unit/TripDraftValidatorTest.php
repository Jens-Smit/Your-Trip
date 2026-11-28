<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\TripDraftValidator;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

final class TripDraftValidatorTest extends TestCase
{
    public function testValidDraftHasNoWarnings(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', 'desc', 'torre-de-belem', 9 * 60, 60, null),
                new TripDraftActivity('Alfama', 'desc', 'alfama', 13 * 60, 120, null),
            ]),
        ]);

        $validator = new TripDraftValidator(new DistanceCalculator());

        self::assertSame([], $validator->validate($draft, $places));
    }

    public function testDetectsOverlappingActivities(): void
    {
        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('A', null, null, 9 * 60, 120, null),
                new TripDraftActivity('B', null, null, 10 * 60, 60, null),
            ]),
        ]);

        $validator = new TripDraftValidator(new DistanceCalculator());

        self::assertNotEmpty($validator->validate($draft, []));
    }

    public function testDetectsUnrealisticDayTimes(): void
    {
        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Frueh', null, null, 4 * 60, 60, null),
            ]),
        ]);

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, []);

        self::assertNotEmpty($warnings);
    }

    public function testDetectsTooManyActivities(): void
    {
        $activities = [];
        for ($i = 0; $i < 8; ++$i) {
            $activities[] = new TripDraftActivity('A'.$i, null, null, 6 * 60 + $i * 120, 60, null);
        }

        $draft = new TripDraft('s', [new TripDraftDay(1, $activities)]);
        $validator = new TripDraftValidator(new DistanceCalculator());

        self::assertNotEmpty($validator->validate($draft, []));
    }

    public function testDetectsEmptyDay(): void
    {
        $draft = new TripDraft('s', [new TripDraftDay(1, [])]);
        $validator = new TripDraftValidator(new DistanceCalculator());

        self::assertNotEmpty($validator->validate($draft, []));
    }

    public function testDetectsImplausibleTravelTime(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', null, 'torre-de-belem', 9 * 60, 60, null),
                new TripDraftActivity('Alfama sofort danach', null, 'alfama', 10 * 60, 60, null),
            ]),
        ]);

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, $places);

        self::assertNotEmpty($warnings);
    }

    public function testDetectsDuplicateActivitiesOnSameDay(): void
    {
        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', null, 'torre-de-belem', 9 * 60, 60, null),
                new TripDraftActivity('torre de belem', null, 'torre-de-belem', 11 * 60, 60, null),
            ]),
        ]);

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, []);

        self::assertNotEmpty(array_filter($warnings, static fn (string $w): bool => str_contains($w, 'mehrfach')));
    }

    public function testDetectsUnknownPlaceReference(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Unbekannter Ort', null, 'gibt-es-nicht', 9 * 60, 60, null),
            ]),
        ]);

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, $places);

        self::assertNotEmpty(array_filter($warnings, static fn (string $w): bool => str_contains($w, 'unbekannten Ort')));
    }

    public function testDetectsMissingRequestedDays(): void
    {
        $draft = new TripDraft('s', [new TripDraftDay(1, [])], 3);

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, []);

        self::assertNotEmpty(array_filter($warnings, static fn (string $w): bool => str_contains($w, 'fehlen im Plan')));
    }

    public function testDetectsDayBeyondRequestedDuration(): void
    {
        $draft = new TripDraft('s', [
            new TripDraftDay(1, [new TripDraftActivity('A', null, null, 9 * 60, 60, null)]),
            new TripDraftDay(2, [new TripDraftActivity('B', null, null, 9 * 60, 60, null)]),
        ], 1);

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, []);

        self::assertNotEmpty(array_filter($warnings, static fn (string $w): bool => str_contains($w, 'angefragt wurden aber nur')));
    }

    public function testDetectsBudgetExceededByActivityCosts(): void
    {
        $draft = new TripDraft(
            's',
            [new TripDraftDay(1, [new TripDraftActivity('Teuer', null, null, 9 * 60, 60, 50000)])],
            1,
            10000,
            'EUR',
        );

        $validator = new TripDraftValidator(new DistanceCalculator());
        $warnings = $validator->validate($draft, []);

        self::assertNotEmpty(array_filter($warnings, static fn (string $w): bool => str_contains($w, 'ueberschreiten das Budget')));
    }
}
