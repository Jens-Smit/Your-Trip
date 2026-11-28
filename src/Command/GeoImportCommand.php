<?php

declare(strict_types=1);

namespace App\Command;

use App\Geo\Continent;
use App\Message\ImportCountryMessage;
use App\Message\ImportGeoHierarchyMessage;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Starts the automated geographic base import. The heavy work happens
 * asynchronously in the Messenger workers; this command only dispatches
 * the initial messages (continent) or a single country batch.
 */
#[AsCommand(
    name: 'app:geo:import',
    description: 'Dispatches the asynchronous geographic base import (continent or single country).',
)]
final class GeoImportCommand extends Command
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('continent', null, InputOption::VALUE_REQUIRED, 'Continent code, e.g. EU', Continent::EUROPE)
            ->addOption('country', null, InputOption::VALUE_REQUIRED, 'ISO 3166-1 alpha-2 country code, e.g. DE', null);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $country = $input->getOption('country');
        if (is_string($country) && $country !== '') {
            $iso = strtoupper(trim($country));
            if (!preg_match('/^[A-Z]{2}$/', $iso)) {
                $io->error('Bitte einen gueltigen ISO-Laendercode angeben (z. B. DE).');

                return Command::FAILURE;
            }

            $this->messageBus->dispatch(new ImportCountryMessage($iso));
            $io->success(sprintf('Import fuer %s wurde an den Messenger uebergeben. Worker verarbeiten ihn asynchron.', $iso));

            return Command::SUCCESS;
        }

        $continentOption = $input->getOption('continent');
        $continent = strtoupper(is_string($continentOption) ? $continentOption : '');
        $this->messageBus->dispatch(new ImportGeoHierarchyMessage($continent !== '' ? $continent : Continent::EUROPE));
        $io->success(sprintf('Import fuer Kontinent %s wurde an den Messenger uebergeben. Laender werden als einzelne Batches verarbeitet.', $continent));

        return Command::SUCCESS;
    }
}
