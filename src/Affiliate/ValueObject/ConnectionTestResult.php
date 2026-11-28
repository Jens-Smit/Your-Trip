<?php

declare(strict_types=1);

namespace App\Affiliate\ValueObject;

/**
 * Result of a partner connection test. The message must be safe for
 * display and logs: no credentials, tokens or full URLs with secrets.
 */
final class ConnectionTestResult
{
    /**
     * @param array<string, string> $details
     */
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly array $details = [],
    ) {
    }

    public static function unavailable(): self
    {
        return new self(false, 'Fuer diese Integration ist kein automatisierter Verbindungstest verfuegbar.');
    }

    public static function fromThrowable(\Throwable $e): self
    {
        $reason = $e->getMessage();

        return new self(false, 'Verbindungstest fehlgeschlagen: '.mb_substr($reason, 0, 200));
    }
}
