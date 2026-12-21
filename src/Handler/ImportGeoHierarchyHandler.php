<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Exception\GeoImportException;
use App\Exception\UnrecoverableGeoImportException;
use App\Geo\GeoImportService;
use App\Message\ImportCountryMessage;
use App\Message\ImportGeoHierarchyMessage;
use App\Repository\GeoImportRunRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final class ImportGeoHierarchyHandler
{
    public function __construct(
        private readonly GeoImportService $importService,
        private readonly GeoImportRunRepository $runRepository,
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ImportGeoHierarchyMessage $message): void
    {
        $run = new GeoImportRun(GeoImportRun::SCOPE_CONTINENT, DataSource::GEONAMES, $message->continentCode);
        $this->runRepository->save($run);

        try {
            $result = $this->importService->importCountries($message->continentCode, $run);

            foreach ($result['isoCodes'] as $isoCode) {
                $this->messageBus->dispatch(new ImportCountryMessage($isoCode));
            }

            $run->setDetail([
                'countries' => $result['countries'],
                'dispatchedCountries' => count($result['isoCodes']),
                'requests' => $result['requests'],
            ]);
            $run->markCompleted();
            $this->runRepository->save($run);
        } catch (GeoImportException $exception) {
            $this->failRun($run, $message->continentCode, $exception);

            throw $exception->isRetryable()
                ? $exception
                : UnrecoverableGeoImportException::fromGeoImportException($exception);
        } catch (\Throwable $exception) {
            $this->failRun($run, $message->continentCode, $exception);

            throw $exception;
        }
    }

    private function failRun(GeoImportRun $run, string $continent, \Throwable $exception): void
    {
        $run->markFailed($exception->getMessage());
        $this->runRepository->save($run);
        $this->logger->error('Continent geo import failed.', [
            'continent' => $continent,
            'provider_code' => $exception instanceof GeoImportException ? $exception->providerCode() : null,
            'exception' => $exception->getMessage(),
        ]);
    }
}
