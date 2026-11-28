<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Destination;
use App\Message\EnrichDestinationMessage;
use App\Repository\DestinationRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Dispatches the asynchronous tourist enrichment for one destination.
 * Used for regular refresh runs (cron) and for on-demand updates.
 */
#[AsCommand(
    name: 'app:destination:enrich',
    description: 'Dispatches the asynchronous tourist enrichment for a destination (slug).',
)]
final class EnrichDestinationCommand extends Command
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly MessageBusInterface $messageBus,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('slug', InputArgument::REQUIRED, 'Destination slug')
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Enrich even if the data is still fresh');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $slugArgument = $input->getArgument('slug');
        $slug = is_string($slugArgument) ? $slugArgument : '';
        /** @var Destination|null $destination */
        $destination = $this->destinationRepository->findOneBySlugIncludingUnpublished($slug);

        if ($destination === null || $destination->getId() === null) {
            $io->error(sprintf('Destination "%s" nicht gefunden.', $slug));

            return Command::FAILURE;
        }

        $force = (bool) $input->getOption('force');
        $this->messageBus->dispatch(new EnrichDestinationMessage((int) $destination->getId(), $force));
        $io->success(sprintf('Anreicherung fuer "%s" wurde an den Messenger uebergeben.', $destination->getName()));

        return Command::SUCCESS;
    }
}
