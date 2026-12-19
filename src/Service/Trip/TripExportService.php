<?php

declare(strict_types=1);

namespace App\Service\Trip;

use App\Entity\Trip;
use App\Entity\TripDay;
use Twig\Environment;

/**
 * PB-6: PDF-Export der Reise (dompdf), nur mit aktivem Premium (Gate im
 * TripController über PremiumService). Reine Darstellung: keine
 * Geschaeftslogik im Template.
 */
final class TripExportService
{
    public function __construct(
        private readonly Environment $twig,
    ) {
    }

    /** @return array{pdf: string, filename: string} */
    public function renderPdf(Trip $trip): array
    {
        $html = $this->twig->render('trips/export_pdf.html.twig', [
            'trip' => $trip,
            'dayCostsMinor' => $this->dayCostsMinor($trip),
        ]);

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('a4');
        $dompdf->render();

        $pdf = $dompdf->output();
        \assert(is_string($pdf));

        return [
            'pdf' => $pdf,
            'filename' => sprintf('yourtrip-%d.pdf', $trip->getId() ?? 0),
        ];
    }

    /**
     * Tagessummen der geplanten Kosten (Premium-Budget-Modul, PB-6).
     *
     * @return array<int, int> dayIndex => sumMinor
     */
    public function dayCostsMinor(Trip $trip): array
    {
        $sums = [];
        foreach ($trip->getDays() as $day) {
            \assert($day instanceof TripDay);
            $sum = 0;
            foreach ($day->getActivities() as $activity) {
                $sum += $activity->getEstimatedCostMinor() ?? 0;
            }
            $sums[$day->getDayIndex()] = $sum;
        }

        // RI-3: manuelle Unterkunftskosten werden gleichmaessig auf die
        // Uebernachtungen verteilt (deterministisch, ohne erfundene Aufteilung).
        foreach ($trip->getLodgings() as $lodging) {
            $cost = $lodging->getEstimatedCostMinor();
            if ($cost === null || $cost === 0) {
                continue;
            }

            $nights = max(1, $lodging->getCheckOutDayIndex() - $lodging->getCheckInDayIndex());
            $perNight = intdiv($cost, $nights);
            $remainder = $cost - $perNight * $nights;
            $distributed = 0;

            for ($night = 0; $night < $nights; ++$night) {
                $dayIndex = $lodging->getCheckInDayIndex() + $night;
                if (!\array_key_exists($dayIndex, $sums)) {
                    continue;
                }

                $share = $perNight;
                if ($distributed < $remainder) {
                    $share += 1;
                    ++$distributed;
                }
                $sums[$dayIndex] += $share;
            }
        }

        return $sums;
    }
}
