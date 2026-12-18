<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Logging\LogLineRedactor;
use App\Logging\RecentLogReader;
use PHPUnit\Framework\TestCase;

final class RecentLogReaderTest extends TestCase
{
    private string $logsDir;
    private RecentLogReader $reader;

    protected function setUp(): void
    {
        $this->logsDir = sys_get_temp_dir() . '/yourtrip-logs-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($this->logsDir, 0700, true));
        $this->reader = new RecentLogReader($this->logsDir, 'test', new LogLineRedactor());
    }

    protected function tearDown(): void
    {
        foreach (glob($this->logsDir . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        if (is_dir($this->logsDir)) {
            rmdir($this->logsDir);
        }
    }

    public function testReturnsNullWithoutLogFile(): void
    {
        self::assertNull($this->reader->read());
    }

    public function testReadsLastLinesAndMasksSecrets(): void
    {
        $path = $this->logsDir . '/test.log';
        self::assertNotFalse(file_put_contents($path, "eins\nzwei\ndrei password=\"test-secret\"\nvier\n"));

        $tail = $this->reader->read(2);

        self::assertNotNull($tail);
        self::assertSame('test.log', $tail->fileName);
        self::assertSame(['drei password=[redacted]', 'vier'], $tail->lines);
    }

    public function testSelectsLatestRotatingFileForCurrentEnvironment(): void
    {
        $plain = $this->logsDir . '/test.log';
        $older = $this->logsDir . '/test-2026-01-01.log';
        $latest = $this->logsDir . '/test-2026-01-02.log';
        $otherEnvironment = $this->logsDir . '/prod.log';
        self::assertNotFalse(file_put_contents($plain, "plain\n"));
        self::assertNotFalse(file_put_contents($older, "older\n"));
        self::assertNotFalse(file_put_contents($latest, "latest\n"));
        self::assertNotFalse(file_put_contents($otherEnvironment, "other\n"));
        self::assertTrue(touch($plain, 1000));
        self::assertTrue(touch($older, 2000));
        self::assertTrue(touch($latest, 3000));
        self::assertTrue(touch($otherEnvironment, 4000));

        $tail = $this->reader->read();

        self::assertNotNull($tail);
        self::assertSame('test-2026-01-02.log', $tail->fileName);
        self::assertSame(['latest'], $tail->lines);
    }

    public function testReadsLargeFileInChunks(): void
    {
        $lines = [];
        for ($number = 1; $number <= 400; ++$number) {
            $lines[] = sprintf('Zeile %03d %s', $number, str_repeat('x', 60));
        }
        self::assertNotFalse(file_put_contents(
            $this->logsDir . '/test.log',
            implode("\n", $lines) . "\n",
        ));

        $tail = $this->reader->read(200);

        self::assertNotNull($tail);
        self::assertCount(200, $tail->lines);
        self::assertStringStartsWith('Zeile 201 ', $tail->lines[0]);
        self::assertStringStartsWith('Zeile 400 ', $tail->lines[199]);
    }
}
