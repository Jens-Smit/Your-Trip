<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Dto\TripPlanningRequest;
use App\Entity\AiGenerationUsage;
use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\AiTripDraftGenerator;
use App\Service\Planning\AiUsageGuard;
use App\Service\Planning\AiUsageRecorderInterface;
use App\Service\Planning\DeterministicTripDraftGenerator;
use App\Service\Planning\TripDraftValidator;
use App\Service\Planning\TripPlanningService;
use App\Tests\Support\FailingTripPlannerAgent;
use App\Tests\Support\FakeTripPlannerAgent;
use App\Tests\Support\TestDestinationFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Psr\Log\AbstractLogger;

final class TripPlanningServiceTest extends TestCase
{
    public function testUsesAiDraftWhenAgentSucceeds(): void
    {
        $json = '{"summary": "KI-Plan", "days": [{"dayIndex": 1, "activities": []}]}';
        $agent = new FakeTripPlannerAgent($json);
        $recorder = new AiUsageRecorderSpy();
        $service = $this->createService($agent, $recorder);

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), []);

        self::assertTrue($result['usedAi']);
        self::assertSame('KI-Plan', $result['draft']->summary);
    }

    public function testFallsBackDeterministicallyWhenAgentFails(): void
    {
        $recorder = new AiUsageRecorderSpy();
        $service = $this->createService(new FailingTripPlannerAgent(), $recorder);

        $destination = TestDestinationFactory::destination();
        $places = TestDestinationFactory::places($destination);
        $result = $service->createDraft($destination, new TripPlanningRequest(), $places);

        self::assertFalse($result['usedAi']);
        self::assertNotSame('', $result['draft']->summary);
        self::assertNotSame([], $result['draft']->days);
    }

    public function testRecordsAiUsageWithModelAndRuntime(): void
    {
        $json = '{"summary": "KI-Plan", "days": [{"dayIndex": 1, "activities": []}]}';
        $recorder = new AiUsageRecorderSpy();
        $service = $this->createService(new FakeTripPlannerAgent($json), $recorder);

        $destination = TestDestinationFactory::destination();
        $service->createDraft($destination, new TripPlanningRequest(), []);

        self::assertCount(1, $recorder->recordings);
        self::assertSame(AiGenerationUsage::PURPOSE_TRIP_PLANNER, $recorder->recordings[0]['purpose']);
        self::assertTrue($recorder->recordings[0]['usedAi']);
        self::assertSame('gpt-test-model', $recorder->recordings[0]['model']);
        self::assertSame(AiGenerationUsage::STATUS_SUCCESS, $recorder->recordings[0]['resultStatus']);
        self::assertIsInt($recorder->recordings[0]['runtimeMs']);
    }

    public function testRecordsFallbackUsageWhenAgentFails(): void
    {
        $recorder = new AiUsageRecorderSpy();
        $service = $this->createService(new FailingTripPlannerAgent(), $recorder);

        $destination = TestDestinationFactory::destination();
        $service->createDraft($destination, new TripPlanningRequest(), []);

        self::assertCount(1, $recorder->recordings);
        self::assertFalse($recorder->recordings[0]['usedAi']);
        self::assertSame(AiGenerationUsage::STATUS_FALLBACK, $recorder->recordings[0]['resultStatus']);
        self::assertNull($recorder->recordings[0]['model']);
    }

    public function testFallsBackWhenTokenBudgetIsExhausted(): void
    {
        $recorder = new AiUsageRecorderSpy();
        $agent = new FakeTripPlannerAgent('{"summary": "KI", "days": [{"dayIndex": 1, "activities": []}]}');
        $guard = new AiUsageGuard(new ArrayAdapter(), 100);
        $guard->consume(150);
        $service = $this->createService($agent, $recorder, $guard);

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), TestDestinationFactory::places($destination));

        self::assertFalse($result['usedAi']);
        self::assertSame(AiGenerationUsage::STATUS_FALLBACK, $recorder->recordings[0]['resultStatus']);
    }

    public function testSkipsAiWhenNotAllowedPerContext(): void
    {
        $recorder = new AiUsageRecorderSpy();
        $agent = new FakeTripPlannerAgent('{"summary": "KI", "days": [{"dayIndex": 1, "activities": []}]}');
        $service = $this->createService($agent, $recorder);

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft(
            $destination,
            new TripPlanningRequest(),
            TestDestinationFactory::places($destination),
            false,
        );

        self::assertFalse($result['usedAi']);
        self::assertSame(AiGenerationUsage::STATUS_FALLBACK, $recorder->recordings[0]['resultStatus']);
    }

    public function testFallbackOnInvalidJsonDoesNotLogApiKey(): void
    {
        $agent = new FakeTripPlannerAgent('not json at all');
        $recorder = new AiUsageRecorderSpy();
        $logs = new CapturingLogger();
        $service = new TripPlanningService(
            new AiTripDraftGenerator($agent),
            new DeterministicTripDraftGenerator(),
            new TripDraftValidator(new DistanceCalculator()),
            $agent,
            $recorder,
            new AiUsageGuard(new ArrayAdapter(), 500000),
            $logs,
            'gpt-test-model',
        );

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), []);

        self::assertFalse($result['usedAi']);
        foreach ($logs->entries as $entry) {
            self::assertStringNotContainsString('sk-', $entry);
            self::assertStringNotContainsString('Bearer ', $entry);
        }
    }

    private function createService(\App\AI\TripPlannerAgentInterface $agent, AiUsageRecorderInterface $recorder, ?AiUsageGuard $guard = null): TripPlanningService
    {
        return new TripPlanningService(
            new AiTripDraftGenerator($agent),
            new DeterministicTripDraftGenerator(),
            new TripDraftValidator(new DistanceCalculator()),
            $agent,
            $recorder,
            $guard ?? new AiUsageGuard(new ArrayAdapter(), 500000),
            new class() extends AbstractLogger {
                /** @param array<string, mixed> $context */
                public function log($level, string|\Stringable $message, array $context = []): void
                {
                }
            },
            'gpt-test-model',
        );
    }
}

/**
 * AP-3: captures log entries to assert that no provider credentials
 * leak into logs on invalid JSON, timeouts or provider failures.
 */
final class CapturingLogger extends AbstractLogger
{
    /** @var list<string> */
    public array $entries = [];

    /** @param array<string, mixed> $context */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->entries[] = (string) $message . ' ' . json_encode($context, JSON_THROW_ON_ERROR);
    }
}

final class AiUsageRecorderSpy implements AiUsageRecorderInterface
{
    /** @var list<array<string, mixed>> */
    public array $recordings = [];

    public function record(
        string $purpose,
        bool $usedAi,
        string $provider,
        ?string $model,
        string $promptVersion,
        string $resultStatus,
        ?array $tokenUsage,
        ?int $runtimeMs,
    ): void {
        $this->recordings[] = [
            'purpose' => $purpose,
            'usedAi' => $usedAi,
            'provider' => $provider,
            'model' => $model,
            'promptVersion' => $promptVersion,
            'resultStatus' => $resultStatus,
            'tokenUsage' => $tokenUsage,
            'runtimeMs' => $runtimeMs,
        ];
    }
}
