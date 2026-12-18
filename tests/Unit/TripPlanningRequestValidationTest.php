<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripPlanningRequest;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class TripPlanningRequestValidationTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    public function testMinimalRequestIsValid(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationQuery = 'Lissabon';

        $violations = $this->validator->validate($request);

        self::assertCount(0, $violations);
    }

    public function testEmptyDestinationQueryIsRejected(): void
    {
        $request = new TripPlanningRequest();

        $violations = $this->validator->validate($request);

        self::assertGreaterThan(0, $violations->count());
    }

    public function testFreeTextDestinationQueryAloneIsValid(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationQuery = 'Luebeck';

        $violations = $this->validator->validate($request);

        self::assertCount(0, $violations);
    }

    public function testNegativeAdultsIsRejected(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationQuery = 'Lissabon';
        $request->adults = -1;

        $violations = $this->validator->validate($request);

        self::assertGreaterThan(0, $violations->count());
    }

    public function testInvalidInterestIsRejected(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationQuery = 'Lissabon';
        $request->interests = ['spaceflights'];

        $violations = $this->validator->validate($request);

        self::assertGreaterThan(0, $violations->count());
    }

    public function testInvalidMobilityIsRejected(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationQuery = 'Lissabon';
        $request->mobility = 'teleport';

        $violations = $this->validator->validate($request);

        self::assertGreaterThan(0, $violations->count());
    }

    public function testTripDurationCalculation(): void
    {
        $request = new TripPlanningRequest();
        self::assertSame(1, $request->getTripDurationDays());

        $request->startDate = new \DateTimeImmutable('2026-06-01');
        $request->endDate = new \DateTimeImmutable('2026-06-05');
        self::assertSame(5, $request->getTripDurationDays());
    }

    public function testBudgetEurMapsToMinorUnits(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationQuery = 'Lissabon';
        $request->setBudgetEur(12.34);

        self::assertSame(1234, $request->budgetTotalMinor);
        self::assertSame(12.34, $request->getBudgetEur());

        $request->setBudgetEur(null);
        self::assertNull($request->budgetTotalMinor);
        self::assertNull($request->getBudgetEur());
    }
}
