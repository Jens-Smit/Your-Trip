<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\AI\AiCommentModerationAgent;
use App\Entity\ActivityComment;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\AgentInterface;

final class AiCommentModerationAgentTest extends TestCase
{
    public function testParsesApprovalVerdict(): void
    {
        $verdict = $this->agent()->parseVerdict('{"approved": true, "reason": null, "confidence": 0.9}');

        self::assertNotNull($verdict);
        self::assertTrue($verdict->approved);
        self::assertNull($verdict->reason);
        self::assertSame(0.9, $verdict->confidence);
    }

    public function testParsesRejectionWithFixedReason(): void
    {
        $verdict = $this->agent()->parseVerdict('{"approved": false, "reason": "hate", "confidence": 0.99}');

        self::assertNotNull($verdict);
        self::assertFalse($verdict->approved);
        self::assertSame(ActivityComment::REASON_HATE, $verdict->reason);
    }

    public function testStripsMarkdownFencesAroundJson(): void
    {
        $content = "```json\n{\"approved\": true, \"reason\": null, \"confidence\": 1}\n```";

        $verdict = $this->agent()->parseVerdict($content);

        self::assertNotNull($verdict);
        self::assertTrue($verdict->approved);
    }

    /** @return list<array{0: string}> */
    public static function invalidPayloadProvider(): array
    {
        return [
            ['garbage'],
            ['{"approved": "yes"}'],
            ['{"approved": true, "reason": "hate"}'],
            ['{"approved": false, "reason": null}'],
            ['{"approved": false, "reason": "made_up"}'],
            ['{"approved": true, "reason": "spam", "confidence": 0.5}'],
            [''],
        ];
    }

    /** @dataProvider invalidPayloadProvider */
    public function testInvalidPayloadsAreRejected(string $content): void
    {
        self::assertNull($this->agent()->parseVerdict($content));
    }

    public function testConfidenceIsClampedToUnitInterval(): void
    {
        $verdict = $this->agent()->parseVerdict('{"approved": false, "reason": "low_value", "confidence": 2}');

        self::assertNotNull($verdict);
        self::assertSame(1.0, $verdict->confidence);
    }

    private function agent(): AiCommentModerationAgent
    {
        return new AiCommentModerationAgent($this->createStub(AgentInterface::class));
    }
}
