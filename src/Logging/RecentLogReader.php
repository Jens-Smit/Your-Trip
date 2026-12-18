<?php

declare(strict_types=1);

namespace App\Logging;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class RecentLogReader
{
    private const int DEFAULT_LIMIT = 200;
    private const int MAX_LIMIT = 500;
    private const int CHUNK_SIZE = 8192;
    private const int MAX_BYTES = 1048576;

    public function __construct(
        #[Autowire(param: 'app.log_dir')]
        private readonly string $logsDir,
        #[Autowire(param: 'app.log_environment')]
        private readonly string $environment,
        private readonly LogLineRedactor $redactor,
    ) {
    }

    public function read(int $limit = self::DEFAULT_LIMIT): ?LogTail
    {
        $path = $this->latestLogFile();
        if ($path === null) {
            return null;
        }

        $limit = max(1, min($limit, self::MAX_LIMIT));
        $lines = $this->readLastLines($path, $limit);
        $lines = array_map(
            fn (string $line): string => $this->redactor->redact($line),
            $lines,
        );

        return new LogTail(basename($path), array_values($lines));
    }

    private function latestLogFile(): ?string
    {
        if (!is_dir($this->logsDir)) {
            return null;
        }

        $pattern = '/^' . preg_quote($this->environment, '/') . '(?:-\d{4}-\d{2}-\d{2})?\.log$/';
        $entries = scandir($this->logsDir);
        if ($entries === false) {
            return null;
        }

        $latestPath = null;
        $latestMtime = -1;
        $latestName = '';
        foreach ($entries as $name) {
            if (preg_match($pattern, $name) !== 1) {
                continue;
            }

            $path = $this->logsDir . '/' . $name;
            if (!is_file($path) || !is_readable($path)) {
                continue;
            }

            $mtime = filemtime($path);
            $mtime = is_int($mtime) ? $mtime : 0;
            if ($latestPath === null || $mtime > $latestMtime || ($mtime === $latestMtime && $name > $latestName)) {
                $latestPath = $path;
                $latestMtime = $mtime;
                $latestName = $name;
            }
        }

        return $latestPath;
    }

    /** @return list<string> */
    private function readLastLines(string $path, int $limit): array
    {
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        try {
            if (fseek($handle, 0, SEEK_END) !== 0) {
                return [];
            }

            $end = ftell($handle);
            if ($end === false || $end === 0) {
                return [];
            }

            $position = $end;
            $bytesRead = 0;
            $buffer = '';
            while ($position > 0 && $bytesRead < self::MAX_BYTES && substr_count($buffer, "\n") <= $limit) {
                $chunkSize = min(self::CHUNK_SIZE, $position);
                if ($bytesRead + $chunkSize > self::MAX_BYTES) {
                    $chunkSize = self::MAX_BYTES - $bytesRead;
                }
                if ($chunkSize <= 0) {
                    break;
                }

                $position -= $chunkSize;
                if (fseek($handle, $position) !== 0) {
                    return [];
                }

                $chunk = fread($handle, $chunkSize);
                if ($chunk === false) {
                    return [];
                }

                $buffer = $chunk . $buffer;
                $bytesRead += $chunkSize;
            }

            $lines = preg_split('/\r\n|\n|\r/', $buffer);
            if ($lines === false) {
                return [];
            }

            if ($position > 0 && $lines !== []) {
                array_shift($lines);
            }

            $lines = array_values(array_filter(
                $lines,
                static fn (string $line): bool => $line !== '',
            ));

            return array_slice($lines, -$limit);
        } finally {
            fclose($handle);
        }
    }
}
