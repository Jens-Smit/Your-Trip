<?php

declare(strict_types=1);

namespace App\Service\Billing;

use App\Entity\Invoice;
use Twig\Environment;

/**
 * PB-7: Beleg-PDF mit allen Pflichtangaben nach Paragraph 14 UStG:
 * Namen und Anschriften beider Parteien, fortlaufende Belegnummer,
 * Leistungsdatum und Leistungszeitraum, Betrag, Steuernummer des
 * Betreibers (Env-Parameter) und Hinweis auf die Steuerbefreiung nach
 * Paragraph 19 UStG. Solange die Betreiberangaben (PB-H-4) ungesetzt
 * sind, enthaelt der Beleg einen sichtbaren Platzhalter, der den
 * produktiven Einsatz blockiert (Livegang-Kriterium).
 */
final class InvoiceDocumentService
{
    public function __construct(
        private readonly Environment $twig,
        private readonly string $operatorName,
        private readonly string $operatorAddress,
        private readonly string $taxNumber,
    ) {
    }

    /** @return array{pdf: string, filename: string} */
    public function renderPdf(Invoice $invoice): array
    {
        $html = $this->twig->render('billing/invoice_pdf.html.twig', [
            'invoice' => $invoice,
            'operatorName' => $this->operatorName,
            'operatorAddress' => $this->operatorAddress,
            'taxNumber' => $this->taxNumber,
        ]);

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('a4');
        $dompdf->render();

        $pdf = $dompdf->output();
        \assert(is_string($pdf));

        return [
            'pdf' => $pdf,
            'filename' => sprintf('%s.pdf', $invoice->getNumber()),
        ];
    }

    public function operatorDetailsComplete(): bool
    {
        return $this->operatorName !== '' && $this->operatorAddress !== '' && $this->taxNumber !== '';
    }
}
