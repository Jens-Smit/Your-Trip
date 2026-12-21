<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\Messenger\Exception\UnrecoverableExceptionInterface;

/**
 * Wraps a non-retryable GeoImportException (authentication, configuration,
 * invalid parameter, exceeded quota) so Messenger does not repeat the
 * failed request automatically.
 */
final class UnrecoverableGeoImportException extends GeoImportException implements UnrecoverableExceptionInterface
{
    public static function fromGeoImportException(GeoImportException $exception): self
    {
        return new self($exception->getMessage(), 0, $exception);
    }
}
