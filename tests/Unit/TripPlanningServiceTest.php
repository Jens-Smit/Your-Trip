<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripPlanningRequest;
use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\AiTripDraftGenerator;
use App\Service\Planning\DeterministicTripDraftGenerator;
use App\Service\Planning\TripDraftValidator;
use App\Service\Planning\TripPlanningService;
use App\Tests\Support\FailingTripPlannerAgent;
use App\Tests\Support\FakeTripPlannerAgent;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

final class TripPlanningServiceTest extends TestCase
{
    public function testUsesAiDraftWhenAgentSucceeds(): void
    {
        $json = '{"summary": "KI-Plan", "days": [{"dayIndex": 1, "activities": []}]}';
        $service = $this->createService(new FakeTripPlannerAgent($json));

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), []);

        self::assertTrue($result['usedAi']);
        self::assertSame('KI-Plan', $result['draft']->summary);
    }

    public function testFallsBackDeterministicallyWhenAgentFails(): void
    {
        $service = $this->createService(new FailingTripPlannerAgent());

        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);
        $result = $service->createDraft($destination, new TripPlanningRequest(), $places);

        self::assertFalse($result['usedAi']);
        self::assertNotSame('', $result['draft']->summary);
        self::assertNotSame([], $result['draft']->days);
    }

    private function createService(\App\AI\TripPlannerAgentInterface $agent): TripPlanningService
    {
        return new TripPlanningService(
            new AiTripDraftGenerator($agent),
            new DeterministicTripDraftGenerator(),
            new TripDraftValidator(new DistanceCalculator()),
            new class() extends AbstractLogger {
                /** @param array<string, mixed> $context */
                public function log($level, string|\Stringable $message, array $context = []): void
                {
                }
            },
            'gpt-4o-mini',
        );
    }
}
