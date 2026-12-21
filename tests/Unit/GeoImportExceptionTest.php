<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Exception\GeoImportException;
use App\Exception\UnrecoverableGeoImportException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\UnrecoverableExceptionInterface;

final class GeoImportExceptionTest extends TestCase
{
    public function testProviderStatusCarriesCodeAndProvider(): void
    {
        $exception = GeoImportException::providerStatus(GeoImportException::PROVIDER_GEONAMES, 18, 'Tageslimit erreicht');

        self::assertSame('geonames', $exception->provider());
        self::assertSame(18, $exception->providerCode());
        self::assertStringContainsString('Code 18', $exception->getMessage());
        self::assertTrue($exception->isQuotaExceeded());
        self::assertFalse($exception->isRetryable());
    }

    public function testGeoNamesErrorCodeClassification(): void
    {
        $auth = GeoImportException::providerStatus('geonames', GeoImportException::CODE_AUTHORIZATION, 'invalid username');
        self::assertTrue($auth->isAuthenticationError());
        self::assertFalse($auth->isRetryable());

        $invalid = GeoImportException::providerStatus('geonames', GeoImportException::CODE_INVALID_PARAMETER, 'bad parameter');
        self::assertTrue($invalid->isInvalidParameter());
        self::assertFalse($invalid->isRetryable());

        foreach ([GeoImportException::CODE_DAILY_LIMIT, GeoImportException::CODE_HOURLY_LIMIT, GeoImportException::CODE_WEEKLY_LIMIT] as $code) {
            $quota = GeoImportException::providerStatus('geonames', $code, 'limit');
            self::assertTrue($quota->isQuotaExceeded());
            self::assertFalse($quota->isRetryable());
        }

        $timeout = GeoImportException::providerStatus('geonames', GeoImportException::CODE_DATABASE_TIMEOUT, 'timeout');
        self::assertTrue($timeout->isRetryable());

        $overloaded = GeoImportException::providerStatus('geonames', GeoImportException::CODE_SERVER_OVERLOADED, 'overloaded');
        self::assertTrue($overloaded->isRetryable());
    }

    public function testUnconfiguredIsAuthenticationErrorAndNotRetryable(): void
    {
        $exception = GeoImportException::unconfigured('GeoNames-Benutzername ist nicht konfiguriert.');

        self::assertTrue($exception->isAuthenticationError());
        self::assertFalse($exception->isRetryable());
    }

    public function testNetworkFailureWithoutProviderCodeIsRetryable(): void
    {
        $exception = new GeoImportException('GeoNames-API nicht erreichbar.', 0, new \RuntimeException('dns'));

        self::assertNull($exception->providerCode());
        self::assertNull($exception->provider());
        self::assertTrue($exception->isRetryable());
    }

    public function testUnrecoverableWrapperStopsMessengerRetries(): void
    {
        $cause = GeoImportException::providerStatus('geonames', GeoImportException::CODE_AUTHORIZATION, 'invalid username');
        $wrapped = UnrecoverableGeoImportException::fromGeoImportException($cause);

        self::assertInstanceOf(UnrecoverableExceptionInterface::class, $wrapped);
        self::assertSame($cause->getMessage(), $wrapped->getMessage());
        self::assertSame($cause, $wrapped->getPrevious());
    }
}
