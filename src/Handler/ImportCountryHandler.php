<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Geo\GeoImportService;
use App\Message\ImportCountryMessage;
use App\Repository\GeoImportRunRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class ImportCountryHandler
{
    public function __construct(
        private readonly GeoImportService $importService,
        private readonly GeoImportRunRepository $runRepository,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(ImportCountryMessage $message): void
    {
        $run = new GeoImportRun(GeoImportRun::SCOPE_COUNTRY, DataSource::GEONAMES, $message->countryIso);
        $this->runRepository->save($run);

        try {
            $result = $this->importService->importCountry($message->countryIso, $run);
            $run->setDetail($result);
            $run->markCompleted();
            $this->runRepository->save($run);
        } catch (\Throwable $exception) {
            $run->markFailed($exception->getMessage());
            $this->runRepository->save($run);
            $this->logger->error('Country geo import failed.', ['country' => $message->countryIso, 'exception' => $exception->getMessage()]);

            throw $exception;
        }
    }
}
