<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AbstractController;
use Jenssmit\AnalyticsBundle\Service\StatsService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Analytics-Dashboard im Admin-Bereich auf Basis des AnalyticsBundle.
 * Zeigt ausschliesslich aggregierte Werte des konfigurierten site_key;
 * Zugriffschutz erfolgt ueber die access_controls (^/admin -> ROLE_ADMIN).
 */
#[Route('/admin/analytics')]
final class AnalyticsAdminController extends AbstractController
{
    private const array ALLOWED_PERIODS = [7, 30, 90];
    private const int DEFAULT_PERIOD_DAYS = 30;
    private const int RANK_LIMIT = 10;

    public function __construct(private readonly StatsService $stats)
    {
    }

    #[Route('', name: 'app_admin_analytics', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $days = $request->query->getInt('days', self::DEFAULT_PERIOD_DAYS);
        if (!\in_array($days, self::ALLOWED_PERIODS, true)) {
            throw new BadRequestHttpException(\sprintf('Unzulässiger Zeitraum: %d Tage.', $days));
        }

        return $this->render('admin/analytics/index.html.twig', [
            'days' => $days,
            'periods' => self::ALLOWED_PERIODS,
            'summary' => $this->reportData($this->stats->summary($days)),
            'timeseries' => $this->reportData($this->stats->timeseries($days)),
            'topPages' => $this->reportData($this->stats->topPages(self::RANK_LIMIT, $days)),
            'referrers' => $this->reportData($this->stats->referrers(self::RANK_LIMIT, $days)),
            'devices' => $this->reportData($this->stats->devices(self::RANK_LIMIT, $days)),
            'sources' => $this->reportData($this->stats->sources(self::RANK_LIMIT, $days)),
            'rankLimit' => self::RANK_LIMIT,
        ]);
    }

    /**
     * Der StatsService verpackt jeden Report in den einheitlichen Vertrag
     * aus site, period, data und meta; das Dashboard braucht nur `data`.
     *
     * @param array<string, mixed> $envelope
     *
     * @return array<string, mixed>
     */
    private function reportData(array $envelope): array
    {
        $data = $envelope['data'] ?? [];
        \assert(\is_array($data));

        return $data;
    }
}
