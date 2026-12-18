<?php

declare(strict_types=1);

namespace App\Logging;

final class LogLineRedactor
{
    private const int MAX_LINE_LENGTH = 4000;
    private const string SECRET_KEYS = '[a-z0-9_]*(?:password|passwort|passwd|pwd|secret|token|api[_-]?key|authorization|cookie|dsn)[a-z0-9_]*|database_url';

    public function redact(string $line): string
    {
        $redacted = preg_replace(
            '/([\x22\x27]?(?:' . self::SECRET_KEYS . ')[\x22\x27]?)(\s*[:=]\s*)(\x22[^\x22]*\x22|\x27[^\x27]*\x27|[^,;}]+)/i',
            '${1}${2}[redacted]',
            $line,
        ) ?? $line;

        $redacted = preg_replace(
            '/([a-z][a-z0-9+.-]*:\/\/)[^\/\s:@]+:[^\/\s@]+@/i',
            '$1[redacted]@',
            $redacted,
        ) ?? $redacted;

        $redacted = preg_replace(
            '/(\bBearer\s+)[a-z0-9._~+\/-]+/i',
            '$1[redacted]',
            $redacted,
        ) ?? $redacted;

        return mb_strimwidth($redacted, 0, self::MAX_LINE_LENGTH, '…');
    }
}
