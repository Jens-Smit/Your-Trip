<?php

declare(strict_types=1);

namespace App\Command;

use App\Media\DestinationImageService;
use App\Repository\DestinationRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Backfill für die Bildversorgung mit Garantie statt Zufall: laeuft taeglich
 * im Scheduler und holt Bilder fuer Destinationen ohne Titelbild nach.
 * Der eskalierende Negativ-Cache (1/7/30 Tage) verhindert Sturms gegen die
 * Commons-API; ein fehlgeschlagener Einzellookup bricht den Lauf nicht.
 */
#[AsCommand(
    name: 'app:images:backfill',
    description: 'Fills missing destination images via the deterministic lookup chain.',
)]
final class ImageBackfillCommand extends Command
{
    public function __construct(
        private readonly DestinationRepository $destinationRepository,
        private readonly DestinationImageService $imageService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of destinations per run.', '25');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limitOption = $input->getOption('limit');
        $limit = is_string($limitOption) && ctype_digit($limitOption) ? max(1, (int) $limitOption) : 25;

        // Ueberlimit abfragen: Destinationen im Negativ-Cache-Fenster
        // ueberspringt decorate() selbst, frische Kandidaten nicht.
        $candidates = $this->destinationRepository->findWithoutImage($limit * 4);

        $processed = 0;
        foreach ($candidates as $destination) {
            if ($processed >= $limit) {
                break;
            }

            $before = $destination->getImageUrl();
            $this->imageService->decorate([$destination]);

            if ($destination->getImageUrl() !== $before) {
                $io->writeln(sprintf('Bild gesetzt: %s', $destination->getSlug()));
            }

            ++$processed;
        }

        $io->writeln(sprintf('Bild-Backfill: %d Destinationen geprueft.', $processed));

        return Command::SUCCESS;
    }
}
