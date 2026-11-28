<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Dto\TripPlanningRequest;
use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\TripDraftValidator;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

/**
 * Additional plausibility rules (audit P1.5): day count vs requested range,
 * duplicate activities, negative times/costs and unknown place slugs.
 */
final class TripDraftValidatorExtendedTest extends TestCase
{
    public function testDetectsDayCountMismatchWithRequestedRange(): void
    {
        $request = new TripPlanningRequest();
        $request->startDate = new \DateTimeImmutable('2026-06-01', new \DateTimeZone('UTC'));
        $request->endDate = new \DateTimeImmutable('2026-06-03', new \DateTimeZone('UTC'));

        $draft = new TripDraft('s', [
            new TripDraftDay(1, [new TripDraftActivity('A', null, null, 9 * 60, 60, null)]),
        ]);

        $warnings = $this->validator()->validate($draft, [], $request);

        self::assertNotEmpty(array_filter($warnings, static fn (string $warning): bool => str_contains($warning, 'angefragt wurden 3')));
    }

    public function testMatchingDayCountHasNoMismatchWarning(): void
    {
        $request = new TripPlanningRequest();
        $request->startDate = new \DateTimeImmutable('2026-06-01', new \DateTimeZone('UTC'));
        $request->endDate = new \DateTimeImmutable('2026-06-02', new \DateTimeZone('UTC'));

        $draft = new TripDraft('s', [
            new TripDraftDay(1, [new TripDraftActivity('A', null, null, 9 * 60, 60, null)]),
            new TripDraftDay(2, [new TripDraftActivity('B', null, null, 10 * 60, 60, null)]),
        ]);

        $warnings = $this->validator()->validate($draft, [], $request);

        self::assertSame([], array_filter($warnings, static fn (string $warning): bool => str_contains($warning, 'angefragt wurden')));
    }

    public function testDetectsDuplicateActivitiesPerDay(): void
    {
        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Museumsbesuch', null, null, 9 * 60, 60, null),
                new TripDraftActivity('Museumsbesuch', null, null, 12 * 60, 60, null),
            ]),
        ]);

        $warnings = $this->validator()->validate($draft, []);

        self::assertNotEmpty(array_filter($warnings, static fn (string $warning): bool => str_contains($warning, 'mehrfach vor')));
    }

    public function testDetectsNegativeDurationsAndCosts(): void
    {
        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Negativ', null, null, 9 * 60, -30, null),
                new TripDraftActivity('Kosten', null, null, 11 * 60, 60, -500),
            ]),
        ]);

        $warnings = $this->validator()->validate($draft, []);

        self::assertNotEmpty(array_filter($warnings, static fn (string $warning): bool => str_contains($warning, 'ungueltige Zeiten')));
        self::assertNotEmpty(array_filter($warnings, static fn (string $warning): bool => str_contains($warning, 'negative Kosten')));
    }

    public function testUnknownPlaceSlugIsFlaggedAsUnverified(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('s', [
            new TripDraftDay(1, [
                new TripDraftActivity('Unbekannter Ort', null, 'gibts-nicht', 9 * 60, 60, null),
            ]),
        ]);

        $warnings = $this->validator()->validate($draft, $places);

        self::assertNotEmpty(array_filter($warnings, static fn (string $warning): bool => str_contains($warning, 'nicht verifiziert')));
    }

    private function validator(): TripDraftValidator
    {
        return new TripDraftValidator(new DistanceCalculator());
    }
}
