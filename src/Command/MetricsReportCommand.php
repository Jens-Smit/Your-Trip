<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\TripActivity;
use App\Repository\AiGenerationUsageRepository;
use App\Repository\AffiliateClickRepository;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Repository\PlaceRepository;
use App\Repository\TripActivityRepository;
use App\Repository\TripLodgingRepository;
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
        private readonly PlaceRepository $placeRepository,
        private readonly TripActivityRepository $activityRepository,
        private readonly TripLodgingRepository $lodgingRepository,
        private readonly GeoImportRunRepository $geoRunRepository,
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
        $output->writeln(sprintf('- Planungssitzungen gesamt: %d', $this->sessionRepository->count([])));
        $output->writeln(sprintf('- Veroeffentlichte Destinationen: %d', $this->destinationRepository->count(['published' => true])));
        // RI-4: Wirkungsgrundlage fuer die Affiliate-Bewertung (Annahme:
        // Uebernahmequote korreliert mit Klickwert). Nur Zaehler.
        $output->writeln(sprintf('- Uebernommene Mahlzeiten gesamt: %d', $this->activityRepository->countByKind(TripActivity::KIND_MEAL)));
        $output->writeln(sprintf('- Uebernommene Unterkuenfte gesamt: %d', $this->lodgingRepository->count([])));
        $output->writeln(sprintf('- Affiliate-Klicks gesamt: %d', $this->clickRepository->count([])));
        $output->writeln(sprintf('- Affiliate-Klicks (7 Tage): %d', $this->clickRepository->countSince($since7d)));
        $output->writeln(sprintf('- Planungssitzungen (24 h): %d', $this->sessionRepository->countSince($since24h)));

        // Bildversorgung mit Garantie statt Zufall: Coverage bleibt sichtbar
        // messbar - eine Destination ohne Bild faellt hier auf.
        $destinationsTotal = $this->destinationRepository->count(['published' => true]);
        $destinationsWithImage = $this->destinationRepository->countPublishedWithImage();
        $placesWithImage = $this->placeRepository->countWithImage();
        $output->writeln(sprintf('- Destinationen mit Titelbild: %d/%d (%.1f%%)', $destinationsWithImage, $destinationsTotal, $destinationsTotal > 0 ? $destinationsWithImage / $destinationsTotal * 100 : 0.0));
        $output->writeln(sprintf('- Places mit Bild: %d', $placesWithImage));

        // P1: Daten-Coverage je Destination - sichtbar machen, wie gut die
        // Plattform mit echten Providerdaten versorgt ist (nur Zaehler).
        $coverage = $this->destinationRepository->dataCoverage();
        $coverageTotal = max(1, $coverage['total']);
        $output->writeln(sprintf('- Destinationen mit POI: %d/%d (%.1f%%)', $coverage['with_places'], $coverage['total'], $coverage['with_places'] / $coverageTotal * 100));
        $output->writeln(sprintf('- Destinationen mit Gastronomie: %d/%d (%.1f%%)', $coverage['with_gastronomy'], $coverage['total'], $coverage['with_gastronomy'] / $coverageTotal * 100));
        $output->writeln(sprintf('- Destinationen mit Unterkuenften: %d/%d (%.1f%%)', $coverage['with_accommodations'], $coverage['total'], $coverage['with_accommodations'] / $coverageTotal * 100));
        $output->writeln(sprintf('- Destinationen mit Aktivitaeten: %d/%d (%.1f%%)', $coverage['with_activities'], $coverage['total'], $coverage['with_activities'] / $coverageTotal * 100));
        $output->writeln(sprintf('- Destinationen mit Wikipedia-Beschreibung: %d/%d (%.1f%%)', $coverage['with_wikipedia_description'], $coverage['total'], $coverage['with_wikipedia_description'] / $coverageTotal * 100));
        $output->writeln(sprintf('- Destinationen mit Koordinaten: %d/%d (%.1f%%)', $coverage['with_coordinates'], $coverage['total'], $coverage['with_coordinates'] / $coverageTotal * 100));

        // Phase 6: Fehlerquote je Provider ueber Import-/Anreicherungslaeufe.
        $runsPerSource = [];
        foreach ($this->geoRunRepository->countRunsByStatusPerSource($since7d) as $row) {
            $runsPerSource[$row['source']] ??= [];
            $runsPerSource[$row['source']][$row['status']] = (int) $row['runs'];
        }
        foreach ($runsPerSource as $sourceKey => $statuses) {
            $completed = $statuses['completed'] ?? 0;
            $failed = $statuses['failed'] ?? 0;
            $totalRuns = $completed + $failed;
            $failureRate = $totalRuns > 0 ? $failed / $totalRuns * 100 : 0.0;
            $output->writeln(sprintf(
                '- Provider-Laeufe (7 Tage) %s: %d erfolgreich, %d fehlgeschlagen (Fehlerquote %.1f%%)',
                $sourceKey,
                $completed,
                $failed,
                $failureRate,
            ));
        }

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
