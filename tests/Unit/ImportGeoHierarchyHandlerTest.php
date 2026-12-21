<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Exception\GeoImportException;
use App\Exception\UnrecoverableGeoImportException;
use App\Geo\GeoImportService;
use App\Handler\ImportGeoHierarchyHandler;
use App\Message\ImportCountryMessage;
use App\Message\ImportGeoHierarchyMessage;
use App\Repository\GeoImportRunRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\UnrecoverableExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final class ImportGeoHierarchyHandlerTest extends TestCase
{
    public function testDispatchesCountryJobsFromImportResultWithoutSecondGatewayQuery(): void
    {
        $importService = $this->createMock(GeoImportService::class);
        $importService->expects(self::once())->method('importCountries')->willReturn([
            'countries' => 2,
            'isoCodes' => ['DE', 'FR'],
            'requests' => 1,
        ]);

        $savedRuns = [];
        $runRepository = $this->createMock(GeoImportRunRepository::class);
        $runRepository->method('save')->willReturnCallback(
            static function (GeoImportRun $saved) use (&$savedRuns): void {
                $savedRuns[] = $saved;
            },
        );

        $dispatched = [];
        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->method('dispatch')->willReturnCallback(
            static function (object $message) use (&$dispatched): Envelope {
                $dispatched[] = $message;

                return new Envelope($message);
            },
        );

        $handler = new ImportGeoHierarchyHandler($importService, $runRepository, $messageBus, new NullLogger());
        $handler(new ImportGeoHierarchyMessage('EU'));

        self::assertCount(2, $dispatched);
        self::assertInstanceOf(ImportCountryMessage::class, $dispatched[0]);
        self::assertSame('DE', $dispatched[0]->countryIso);
        self::assertInstanceOf(ImportCountryMessage::class, $dispatched[1]);
        self::assertSame('FR', $dispatched[1]->countryIso);

        self::assertCount(2, $savedRuns);
        self::assertSame(GeoImportRun::STATUS_COMPLETED, $savedRuns[1]->getStatus());
    }

    public function testNonRetryableProviderErrorStopsMessengerRetries(): void
    {
        $importService = $this->createMock(GeoImportService::class);
        $importService->method('importCountries')->willThrowException(
            GeoImportException::providerStatus('geonames', GeoImportException::CODE_AUTHORIZATION, 'invalid username'),
        );

        $savedRuns = [];
        $runRepository = $this->createMock(GeoImportRunRepository::class);
        $runRepository->method('save')->willReturnCallback(
            static function (GeoImportRun $run) use (&$savedRuns): void {
                $savedRuns[] = $run;
            },
        );

        $messageBus = $this->createMock(MessageBusInterface::class);
        $messageBus->expects(self::never())->method('dispatch');

        $handler = new ImportGeoHierarchyHandler($importService, $runRepository, $messageBus, new NullLogger());

        try {
            $handler(new ImportGeoHierarchyMessage('EU'));
            self::fail('Expected exception.');
        } catch (\Throwable $exception) {
            self::assertInstanceOf(UnrecoverableGeoImportException::class, $exception);
            self::assertInstanceOf(UnrecoverableExceptionInterface::class, $exception);

            self::assertCount(2, $savedRuns);
            self::assertSame(GeoImportRun::STATUS_FAILED, $savedRuns[1]->getStatus());
            self::assertStringContainsString('Code 10', (string) $savedRuns[1]->getError());
        }
    }

    public function testRetryableProviderErrorIsRethrownAsIs(): void
    {
        $cause = GeoImportException::providerStatus('geonames', GeoImportException::CODE_DATABASE_TIMEOUT, 'timeout');

        $importService = $this->createMock(GeoImportService::class);
        $importService->method('importCountries')->willThrowException($cause);

        $runRepository = $this->createMock(GeoImportRunRepository::class);
        $runRepository->method('save');

        $messageBus = $this->createMock(MessageBusInterface::class);

        $handler = new ImportGeoHierarchyHandler($importService, $runRepository, $messageBus, new NullLogger());

        try {
            $handler(new ImportGeoHierarchyMessage('EU'));
            self::fail('Expected GeoImportException.');
        } catch (GeoImportException $exception) {
            self::assertSame($cause, $exception);
            self::assertNotInstanceOf(UnrecoverableGeoImportException::class, $exception);
        }
    }
}
