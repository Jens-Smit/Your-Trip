<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Logging\LogLineRedactor;
use PHPUnit\Framework\TestCase;

final class LogLineRedactorTest extends TestCase
{
    public function testMasksSecretsInCommonLogFormats(): void
    {
        $redactor = new LogLineRedactor();
        $line = 'request failed {"password":"test-password","apiKey":"test-api-key","access_token":"test-token"}'
            . ' postgresql://user:test-pass@db.example/app Bearer test-bearer';

        $redacted = $redactor->redact($line);

        self::assertStringNotContainsString('test-password', $redacted);
        self::assertStringNotContainsString('test-api-key', $redacted);
        self::assertStringNotContainsString('test-token', $redacted);
        self::assertStringNotContainsString('test-pass', $redacted);
        self::assertStringNotContainsString('test-bearer', $redacted);
        self::assertStringContainsString('postgresql://[redacted]@db.example/app', $redacted);
        self::assertStringContainsString('Bearer [redacted]', $redacted);
    }

    public function testMasksCompleteUnquotedAuthorizationAndTokenHash(): void
    {
        $redactor = new LogLineRedactor();

        $authorization = $redactor->redact('Authorization: Bearer test-bearer');
        $tokenHash = $redactor->redact('{"passwordResetTokenHash":"test-hash"}');

        self::assertStringNotContainsString('test-bearer', $authorization);
        self::assertStringNotContainsString('test-hash', $tokenHash);
        self::assertStringContainsString('[redacted]', $authorization);
        self::assertStringContainsString('[redacted]', $tokenHash);
    }

    public function testLeavesOperationalMessageReadable(): void
    {
        $redactor = new LogLineRedactor();
        $line = '[2026-01-01 12:00:00] app.ERROR: GeoNames-API nicht erreichbar {"query":"Kiel"}';

        self::assertSame($line, $redactor->redact($line));
    }

    public function testLimitsLineLength(): void
    {
        $redactor = new LogLineRedactor();

        $redacted = $redactor->redact(str_repeat('a', 5000));

        self::assertLessThanOrEqual(4000, mb_strlen($redacted));
        self::assertStringEndsWith('…', $redacted);
    }
}
