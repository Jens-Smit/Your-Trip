<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripDraft;
use App\Dto\TripDraftActivity;
use App\Dto\TripDraftDay;
use App\Entity\Destination;
use App\Entity\Place;
use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\TripDraftValidator;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

/**
 * AP-4: regression tests for the documented evaluation cases (family trip,
 * round trip, short stay, tight budget). These are the cases the release
 * audit requires to be maintained as the validator evolves.
 */
final class TripDraftValidatorEvaluationTest extends TestCase
{
    private TripDraftValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new TripDraftValidator(new DistanceCalculator());
    }

    public function testFamilyTripWithChildrenAndMixedBudgetStaysPlausible(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('Familienreise', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', 'desc', 'torre-de-belem', 9 * 60, 90, 1500),
                new TripDraftActivity('Alfama', 'desc', 'alfama', 13 * 60, 150, 0),
            ]),
            new TripDraftDay(2, [
                new TripDraftActivity('Alfama', 'desc', 'alfama', 10 * 60, 120, 0),
            ]),
        ], 2, 5000, 'EUR');

        self::assertSame([], $this->validator->validate($draft, $places));
    }

    public function testRoundTripWithTightConnectionsWarnsAboutTravelTime(): void
    {
        $destination = TestDestinationFactory::destination();
        $far = new Place($destination, 'porto', 'Porto', 'city', 'Nordporto.', 41.1579, -8.6291);
        $far->setVisitDurationMinutes(120);
        $places = [...TestDestinationFactory::places($destination), $far];

        $draft = new TripDraft('Rundreise', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', 'desc', 'torre-de-belem', 9 * 60, 60, 0),
                new TripDraftActivity('Porto', 'desc', 'porto', 10 * 60, 120, 0),
            ]),
        ]);

        $warnings = $this->validator->validate($draft, $places);
        self::assertNotEmpty($warnings);
        self::assertNotEmpty(array_filter(
            $warnings,
            static fn (string $warning): bool => str_contains($warning, 'Luftlinie'),
        ));
    }

    public function testShortStayWithOverlongDayIsFlagged(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('Kurzaufenthalt', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', 'desc', 'torre-de-belem', 9 * 60, 60, 0),
                new TripDraftActivity('Alfama', 'desc', 'alfama', 22 * 60, 120, 0),
            ]),
        ], 1, null, 'EUR');

        $warnings = $this->validator->validate($draft, $places);
        self::assertNotEmpty(array_filter(
            $warnings,
            static fn (string $warning): bool => str_contains($warning, 'Tagesrhythmus'),
        ));
    }

    public function testTightBudgetOverrunWarnsWithAmounts(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('Knappes Budget', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', 'desc', 'torre-de-belem', 9 * 60, 60, 40000),
            ]),
        ], 1, 20000, 'EUR');

        $warnings = $this->validator->validate($draft, $places);
        self::assertNotEmpty(array_filter(
            $warnings,
            static fn (string $warning): bool => str_contains($warning, 'ueberschreiten das Budget'),
        ));
    }

    public function testActivityWithoutGeodataProducesWarning(): void
    {
        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);

        $draft = new TripDraft('Freitext', [
            new TripDraftDay(1, [
                new TripDraftActivity('Spaziergang ohne Ort', null, null, 9 * 60, 60, 0),
            ]),
        ], 1, null, 'EUR');

        $warnings = $this->validator->validate($draft, $places);
        self::assertNotEmpty(array_filter(
            $warnings,
            static fn (string $warning): bool => str_contains($warning, 'Reisezeiten konnten dafuer nicht geprueft werden'),
        ));
    }

    public function testRoundTripWithDistantPlacesNeverClaimsDrivingDistance(): void
    {
        $destination = TestDestinationFactory::destination();
        $far = new Place($destination, 'porto', 'Porto', 'city', 'Nordporto.', 41.1579, -8.6291);
        $places = [...TestDestinationFactory::places($destination), $far];

        $draft = new TripDraft('Rundreise', [
            new TripDraftDay(1, [
                new TripDraftActivity('Torre de Belem', 'desc', 'torre-de-belem', 9 * 60, 60, 0),
                new TripDraftActivity('Porto', 'desc', 'porto', 10 * 60, 120, 0),
            ]),
        ]);

        $warnings = $this->validator->validate($draft, $places);

        foreach ($warnings as $warning) {
            self::assertStringNotContainsString('Fahrstrecke', $warning);
            self::assertStringNotContainsString('Fahrzeit', $warning);
        }
    }
}
