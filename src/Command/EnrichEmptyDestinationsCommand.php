<?php

declare(strict_types=1);

namespace App\Command;

use App\Message\EnrichDestinationMessage;
use App\Repository\DestinationRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * M3: scheduler backfill for destinations without usable planning content.
 * Empty enrichment runs no longer mark a destination as fresh, so this
 * command re-dispatches the enrichment for every affected destination
 * once a day until real content arrives.
 */
#[AsCommand(
    name: 'app:destinations:enrich-empty',
    description: 'Dispatches the tourist enrichment for all destinations without places and activities.',
)]
final class EnrichEmptyDestinationsCommand extends Command
{
    private const int DEFAULT_LIMIT = 25;

    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Maximum number of destinations per run', (string) self::DEFAULT_LIMIT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $limitOption = $input->getOption('limit');
        $limit = is_string($limitOption) && ctype_digit($limitOption) ? max(1, (int) $limitOption) : self::DEFAULT_LIMIT;

        $destinations = $this->destinationRepository->findPublishedWithoutTouristData($limit);
        $dispatched = 0;

        foreach ($destinations as $destination) {
            $destinationId = $destination->getId();
            if ($destinationId === null) {
                continue;
            }

            $this->messageBus->dispatch(new EnrichDestinationMessage($destinationId, force: true));
            ++$dispatched;
        }

        if ($dispatched === 0) {
            $io->info('Keine Reiseziele ohne touristische Daten.');

            return Command::SUCCESS;
        }

        $io->success(sprintf('%d Destination(en) ohne touristische Daten an den Messenger übergeben.', $dispatched));

        return Command::SUCCESS;
    }
}
