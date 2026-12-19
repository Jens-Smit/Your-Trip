<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\AI\TripPlannerAgentInterface;
use App\Dto\TripPlanningRequest;
use App\Entity\Activity;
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

    /**
     * M2: referencable enrichment activities are part of the prompt and
     * can be referenced by the AI via their activityId.
     */
    public function testIncludesReferencableActivitiesInThePrompt(): void
    {
        $agent = new PromptCapturingTripPlannerAgent('{"summary": "s", "days": [{"dayIndex": 1, "activities": []}]}');
        $generator = new AiTripDraftGenerator($agent);
        $destination = TestDestinationFactory::destination();

        $activities = [
            new Activity($destination, 'Kajaktour auf der Trave', Activity::CATEGORY_WATER_SPORTS, 53.9, 10.9, 'node/4'),
        ];

        $generator->generate($destination, new TripPlanningRequest(), [], $activities);

        self::assertStringContainsString('Available activities', $agent->prompt);
        self::assertStringContainsString('node/4', $agent->prompt);
        self::assertStringContainsString('Kajaktour auf der Trave', $agent->prompt);
    }

    public function testMapsActivityIdFromTheResponse(): void
    {
        $json = '{"summary": "s", "days": [{"dayIndex": 1, "activities": [{"title": "Kajaktour", "activityId": "node/4", "startMinutes": 600, "durationMinutes": 90}]}]}';
        $generator = new AiTripDraftGenerator(new FakeTripPlannerAgent($json));
        $destination = TestDestinationFactory::destination();

        $draft = $generator->generate($destination, new TripPlanningRequest(), []);

        self::assertSame('node/4', $draft->days[0]->activities[0]->activityId);
    }

    public function testPromptWithoutActivitiesStatesNone(): void
    {
        $agent = new PromptCapturingTripPlannerAgent('{"summary": "s", "days": [{"dayIndex": 1, "activities": []}]}');
        $generator = new AiTripDraftGenerator($agent);
        $destination = TestDestinationFactory::destination();

        $generator->generate($destination, new TripPlanningRequest(), []);

        self::assertStringContainsString('Available activities', $agent->prompt);
        self::assertStringContainsString('- none', $agent->prompt);
    }
}

/**
 * Captures the prompt so tests can assert what the AI actually receives.
 */
final class PromptCapturingTripPlannerAgent implements TripPlannerAgentInterface
{
    public string $prompt = '';

    public function __construct(
        private readonly string $response,
    ) {
    }

    public function generatePlanJson(string $prompt): string
    {
        $this->prompt = $prompt;

        return $this->response;
    }

    public function lastTokenUsage(): ?array
    {
        return null;
    }
}
