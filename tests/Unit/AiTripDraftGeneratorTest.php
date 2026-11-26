<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripPlanningRequest;
use App\Service\Planning\AiTripDraftGenerator;
use App\Service\Planning\InvalidTripDraftException;
use App\Tests\Support\FakeTripPlannerAgent;
use App\Tests\Support\FailingTripPlannerAgent;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;

final class AiTripDraftGeneratorTest extends TestCase
{
    public function testMapsValidJsonResponse(): void
    {
        $json = <<<'JSON'
            {
                "summary": "Stadtrundfahrt",
                "days": [
                    {
                        "dayIndex": 1,
                        "activities": [
                            {
                                "title": "Torre de Belem",
                                "description": "Wehrturm besichtigen",
                                "placeSlug": "torre-de-belem",
                                "startMinutes": 540,
                                "durationMinutes": 60,
                                "estimatedCostMinor": 600
                            }
                        ]
                    }
                ]
            }
            JSON;

        $generator = new AiTripDraftGenerator(new FakeTripPlannerAgent($json));
        $destination = TestDestinationFactory::destination();
        $draft = $generator->generate($destination, new TripPlanningRequest(), TestDestinationFactory::places($destination));

        self::assertSame('Stadtrundfahrt', $draft->summary);
        self::assertCount(1, $draft->days);
        self::assertSame(1, $draft->days[0]->dayIndex);
        self::assertSame('Torre de Belem', $draft->days[0]->activities[0]->title);
        self::assertSame(600, $draft->days[0]->activities[0]->estimatedCostMinor);
    }

    public function testAcceptsMarkdownFencedJson(): void
    {
        $json = "```json\n{\"summary\": \"s\", \"days\": [{\"dayIndex\": 1, \"activities\": []}]}\n```";

        $generator = new AiTripDraftGenerator(new FakeTripPlannerAgent($json));
        $destination = TestDestinationFactory::destination();
        $draft = $generator->generate($destination, new TripPlanningRequest(), []);

        self::assertSame('s', $draft->summary);
    }

    public function testRejectsInvalidJson(): void
    {
        $generator = new AiTripDraftGenerator(new FakeTripPlannerAgent('no json at all'));
        $destination = TestDestinationFactory::destination();

        $this->expectException(InvalidTripDraftException::class);

        $generator->generate($destination, new TripPlanningRequest(), []);
    }

    public function testRejectsResponseWithoutDays(): void
    {
        $generator = new AiTripDraftGenerator(new FakeTripPlannerAgent('{"summary": "s"}'));
        $destination = TestDestinationFactory::destination();

        $this->expectException(InvalidTripDraftException::class);

        $generator->generate($destination, new TripPlanningRequest(), []);
    }

    public function testRejectsIncompleteActivity(): void
    {
        $json = '{"summary": "s", "days": [{"dayIndex": 1, "activities": [{"title": "x"}]}]}';
        $generator = new AiTripDraftGenerator(new FakeTripPlannerAgent($json));
        $destination = TestDestinationFactory::destination();

        $this->expectException(InvalidTripDraftException::class);

        $generator->generate($destination, new TripPlanningRequest(), []);
    }

    public function testPropagatesAgentFailures(): void
    {
        $generator = new AiTripDraftGenerator(new FailingTripPlannerAgent());
        $destination = TestDestinationFactory::destination();

        $this->expectException(\RuntimeException::class);

        $generator->generate($destination, new TripPlanningRequest(), []);
    }
}
