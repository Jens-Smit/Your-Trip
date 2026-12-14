<?php

declare(strict_types=1);

namespace App\Service\Fixtures;

use App\Entity\Plan;
use App\Repository\PlanRepository;

/**
 * PB-2: idempotente Plan-Fixtures (Werkwerte; die zur Abrechnung
 * wirksamen Preise stammen zur Laufzeit aus Env). app:fixtures:load
 * bleibt damit fuer Neuinstallationen und E2E reproduzierbar.
 */
final class PremiumPlanFixtures
{
    public function __construct(
        private readonly PlanRepository $planRepository,
    ) {
    }

    /** @return array{created: int, updated: int} */
    public function ensurePlans(): array
    {
        $created = 0;
        $updated = 0;

        $definitions = [
            [Plan::KEY_MONTHLY, 'Premium monatlich', 399, 1, 1],
            [Plan::KEY_ANNUAL, 'Premium jaehrlich', 3499, 12, 2],
        ];

        foreach ($definitions as [$key, $name, $priceCents, $intervalMonths, $sortOrder]) {
            $plan = $this->planRepository->findByKey($key);
            if ($plan === null) {
                $plan = new Plan($key, $name, $priceCents, $intervalMonths, $sortOrder);
                $this->planRepository->save($plan);
                ++$created;
            } else {
                ++$updated;
            }
        }

        return ['created' => $created, 'updated' => $updated];
    }
}
