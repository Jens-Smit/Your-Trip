<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Provider failure during a geographic import. Carries the machine-readable
 * provider status code (e.g. GeoNames status.value) so callers can decide
 * whether a retry is useful; credentials or request URLs are never part of
 * the exception message.
 */
class GeoImportException extends \RuntimeException
{
    public const string PROVIDER_GEONAMES = 'geonames';

    // GeoNames status codes, see https://www.geonames.org/export/webservice-exception.html
    public const int CODE_AUTHORIZATION = 10;
    public const int CODE_DATABASE_TIMEOUT = 13;
    public const int CODE_INVALID_PARAMETER = 14;
    public const int CODE_DAILY_LIMIT = 18;
    public const int CODE_HOURLY_LIMIT = 19;
    public const int CODE_WEEKLY_LIMIT = 20;
    public const int CODE_SERVER_OVERLOADED = 22;

    // Local (non-GeoNames) marker for missing provider configuration.
    public const int CODE_CONFIGURATION_MISSING = 1000;

    private ?int $providerCode = null;
    private ?string $provider = null;

    final public function __construct(string $message, int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public static function providerStatus(string $provider, int $providerCode, string $message, ?\Throwable $previous = null): self
    {
        if ($providerCode <= 0) {
            return new self($message, 0, $previous);
        }

        $exception = new self(sprintf('%s-Fehler (Code %d): %s', $provider, $providerCode, $message), 0, $previous);
        $exception->provider = $provider;
        $exception->providerCode = $providerCode;

        return $exception;
    }

    public static function unconfigured(string $message): self
    {
        $exception = new self($message);
        $exception->providerCode = self::CODE_CONFIGURATION_MISSING;

        return $exception;
    }

    public function providerCode(): ?int
    {
        return $this->providerCode;
    }

    public function provider(): ?string
    {
        return $this->provider;
    }

    public function isAuthenticationError(): bool
    {
        return $this->providerCode === self::CODE_AUTHORIZATION
            || $this->providerCode === self::CODE_CONFIGURATION_MISSING;
    }

    public function isInvalidParameter(): bool
    {
        return $this->providerCode === self::CODE_INVALID_PARAMETER;
    }

    public function isQuotaExceeded(): bool
    {
        return \in_array($this->providerCode, [self::CODE_DAILY_LIMIT, self::CODE_HOURLY_LIMIT, self::CODE_WEEKLY_LIMIT], true);
    }

    /**
     * Configuration, authentication, parameter and quota errors must not be
     * repeated automatically: a retry would fail again or burn more credits.
     */
    public function isRetryable(): bool
    {
        return !$this->isAuthenticationError()
            && !$this->isInvalidParameter()
            && !$this->isQuotaExceeded();
    }
}
