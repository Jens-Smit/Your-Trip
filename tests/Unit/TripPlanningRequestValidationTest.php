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
        $request->destinationSlug = 'lissabon';

        $violations = $this->validator->validate($request);

        self::assertCount(0, $violations);
    }

    public function testEmptyDestinationSelectionIsRejected(): void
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
        $request->destinationSlug = 'lissabon';
        $request->adults = -1;

        $violations = $this->validator->validate($request);

        self::assertGreaterThan(0, $violations->count());
    }

    public function testInvalidInterestIsRejected(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationSlug = 'lissabon';
        $request->interests = ['spaceflights'];

        $violations = $this->validator->validate($request);

        self::assertGreaterThan(0, $violations->count());
    }

    public function testInvalidMobilityIsRejected(): void
    {
        $request = new TripPlanningRequest();
        $request->destinationSlug = 'lissabon';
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
}
