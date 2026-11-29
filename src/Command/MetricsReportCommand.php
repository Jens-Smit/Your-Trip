<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\AiGenerationUsageRepository;
use App\Repository\AffiliateClickRepository;
use App\Repository\DestinationRepository;
use App\Repository\TripPlanningSessionRepository;
use App\Repository\TripRepository;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * AP-11: privacy-friendly product metrics. Aggregated counters only -
 * no personal data, no per-user rows, no tracking of individuals.
 */
#[AsCommand(
    name: 'app:metrics:report',
    description: 'Prints aggregated, privacy-friendly product metrics (counts only).',
)]
final class MetricsReportCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly TripRepository $tripRepository,
        private readonly TripPlanningSessionRepository $sessionRepository,
        private readonly AiGenerationUsageRepository $aiUsageRepository,
        private readonly AffiliateClickRepository $clickRepository,
        private readonly DestinationRepository $destinationRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $since24h = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('-24 hours');
        $since7d = (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->modify('-7 days');

        $output->writeln('YourTrip Metriken (nur aggregierte Zaehler, keine personenbezogenen Daten):');
        $output->writeln(sprintf('- Konten gesamt: %d', $this->userRepository->count([])));
        $output->writeln(sprintf('- Gespeicherte Reisen gesamt: %d', $this->tripRepository->count([])));
        $output->writeln(sprintf('- Anonyme Planungssitzungen gesamt: %d', $this->sessionRepository->count([])));
        $output->writeln(sprintf('- Veroeffentlichte Destinationen: %d', $this->destinationRepository->count(['published' => true])));
        $output->writeln(sprintf('- Affiliate-Klicks gesamt: %d', $this->clickRepository->count([])));
        $output->writeln(sprintf('- Affiliate-Klicks (7 Tage): %d', $this->clickRepository->countSince($since7d)));
        $output->writeln(sprintf('- Planungssitzungen (24 h): %d', $this->sessionRepository->countSince($since24h)));

        $aiTotal = 0;
        foreach ($this->aiUsageRepository->countByResult($since7d) as $row) {
            $aiTotal += $row['count'];
            $output->writeln(sprintf(
                '- KI-Generierungen (7 Tage) %s/%s: %d',
                $row['purpose'],
                $row['resultStatus'],
                $row['count'],
            ));
        }
        $output->writeln(sprintf('- KI-Generierungen gesamt (7 Tage): %d', $aiTotal));

        return Command::SUCCESS;
    }
}
