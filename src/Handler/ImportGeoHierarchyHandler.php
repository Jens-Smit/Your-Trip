<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\DataSource;
use App\Entity\GeoImportRun;
use App\Geo\Contract\GeoDataGatewayInterface;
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
        private readonly GeoDataGatewayInterface $gateway,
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
            $this->importService->importCountries($message->continentCode, $run);

            $countries = $this->gateway->findCountries($message->continentCode);
            foreach ($countries as $country) {
                $this->messageBus->dispatch(new ImportCountryMessage($country->isoCode));
            }

            $run->setDetail(['dispatchedCountries' => count($countries)]);
            $run->markCompleted();
            $this->runRepository->save($run);
        } catch (\Throwable $exception) {
            $run->markFailed($exception->getMessage());
            $this->runRepository->save($run);
            $this->logger->error('Continent geo import failed.', ['continent' => $message->continentCode, 'exception' => $exception->getMessage()]);

            throw $exception;
        }
    }
}
