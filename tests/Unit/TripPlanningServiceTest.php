<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\AI\TripPlannerAgentInterface;
use App\Dto\TripPlanningRequest;
use App\Entity\Activity;
use App\Entity\AiGenerationUsage;
use App\Service\Geo\DistanceCalculator;
use App\Service\Planning\AiTripDraftGenerator;
use App\Service\Planning\DeterministicTripDraftGenerator;
use App\Service\Planning\AiUsageGuard;
use App\Service\Planning\AiUsageRecorderInterface;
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

    public function testProviderFailureCreatesDeterministicFallbackDraft(): void
    {
        $recorder = new AiUsageRecorderSpy();
        $service = $this->createService(new FailingTripPlannerAgent(), $recorder);

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), TestDestinationFactory::places($destination));

        self::assertFalse($result['usedAi']);
        self::assertStringContainsString('ohne KI erstellt', $result['draft']->summary);
        self::assertStringContainsString('ohne KI erstellt', implode(' ', $result['warnings']));
        self::assertStringContainsString('nicht erreichbar', implode(' ', $result['warnings']));
        self::assertCount(1, $recorder->recordings);
        self::assertFalse($recorder->recordings[0]['usedAi']);
        self::assertSame(AiGenerationUsage::STATUS_FALLBACK, $recorder->recordings[0]['resultStatus']);
    }

    public function testExhaustedTokenBudgetCreatesDeterministicFallbackDraft(): void
    {
        $recorder = new AiUsageRecorderSpy();
        $agent = new FakeTripPlannerAgent('{"summary": "KI", "days": [{"dayIndex": 1, "activities": []}]}');
        $guard = new AiUsageGuard(new ArrayAdapter(), 100);
        $guard->consume(150);
        $service = $this->createService($agent, $recorder, $guard);

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), TestDestinationFactory::places($destination));

        self::assertFalse($result['usedAi']);
        self::assertStringContainsString('ohne KI erstellt', $result['draft']->summary);
        self::assertStringContainsString('ohne KI erstellt', implode(' ', $result['warnings']));
        self::assertSame(AiGenerationUsage::STATUS_FALLBACK, $recorder->recordings[0]['resultStatus']);
    }

    public function testAiNotAllowedPerContextCreatesDeterministicFallbackDraft(): void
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
        self::assertStringContainsString('KI-Limit erschöpft', implode(' ', $result['warnings']));
        self::assertSame(AiGenerationUsage::STATUS_FALLBACK, $recorder->recordings[0]['resultStatus']);
    }

    public function testFailureOnInvalidJsonDoesNotLogApiKey(): void
    {
        $agent = new FakeTripPlannerAgent('not json at all');
        $recorder = new AiUsageRecorderSpy();
        $logs = new CapturingLogger();
        $service = new TripPlanningService(
            new AiTripDraftGenerator($agent),
            new TripDraftValidator(new DistanceCalculator()),
            $agent,
            $recorder,
            new AiUsageGuard(new ArrayAdapter(), 500000),
            $logs,
            'gpt-test-model',
            new DeterministicTripDraftGenerator(),
        );

        $destination = TestDestinationFactory::destination();
        $result = $service->createDraft($destination, new TripPlanningRequest(), []);

        self::assertFalse($result['usedAi']);

        foreach ($logs->entries as $entry) {
            self::assertStringNotContainsString('sk-', $entry);
            self::assertStringNotContainsString('Bearer ', $entry);
        }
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

    /**
     * M2: enrichment activities are passed into the planner prompt.
     */
    public function testActivitiesArePassedIntoThePlannerPrompt(): void
    {
        $agent = new PromptCapturingAgent('{"summary": "s", "days": [{"dayIndex": 1, "activities": []}]}');
        $recorder = new AiUsageRecorderSpy();
        $service = $this->createService($agent, $recorder);

        $destination = TestDestinationFactory::destination();
        $activities = [
            new Activity($destination, 'Kajaktour auf der Trave', Activity::CATEGORY_WATER_SPORTS, 53.9, 10.9, 'node/4'),
        ];

        $service->createDraft($destination, new TripPlanningRequest(), [], true, $activities);

        self::assertStringContainsString('node/4', $agent->prompt);
        self::assertStringContainsString('Kajaktour auf der Trave', $agent->prompt);
    }

    private function createService(\App\AI\TripPlannerAgentInterface $agent, AiUsageRecorderInterface $recorder, ?AiUsageGuard $guard = null): TripPlanningService
    {
        return new TripPlanningService(
            new AiTripDraftGenerator($agent),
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
            new DeterministicTripDraftGenerator(),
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

/**
 * M2: captures the prompt so tests can assert what the AI receives.
 */
final class PromptCapturingAgent implements TripPlannerAgentInterface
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
