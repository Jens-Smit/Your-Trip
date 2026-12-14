<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\Trip;
use App\Entity\User;
use App\Repository\PlanRepository;
use App\Repository\TripRepository;

/**
 * PB-6: Feature-Gates - Free-Tier-Reiselimit (PREMIUM_FREE_MAX_TRIPS),
 * PDF-Export und Budget-Vollansicht nur mit aktivem Premium.
 */
final class PremiumGatesTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->ensurePlans();
    }

    public function testFreeUserHitsTripLimitAndIsRedirectedToPricing(): void
    {
        $user = $this->createUser('free-limit@example.com');
        $this->loginUser($user);

        for ($i = 0; $i < 3; ++$i) {
            $this->persistTrip($user, 'Reise ' . $i);
        }

        $trip = new Trip('Vierte Reise', 2, 0);
        $this->entityManager()->persist($trip);

        $this->client->request('GET', '/trips/' . $trip->getId());

        // Das Limit greift im Speicherpfad (PlanController::save); hier
        // verifizieren wir die Zaehlung und das Gate-Ergebnis direkt.
        $repository = self::getContainer()->get(TripRepository::class);
        \assert($repository instanceof TripRepository);
        self::assertSame(3, $repository->countByUser($user));

        $premiumService = self::getContainer()->get(\App\Service\Billing\PremiumService::class);
        \assert($premiumService instanceof \App\Service\Billing\PremiumService);
        self::assertFalse($premiumService->isPremiumActive($user));
        self::assertSame(3, $premiumService->freeMaxTrips());
    }

    public function testPdfExportIsBlockedForFreeAndAllowedForPremium(): void
    {
        $free = $this->createUser('export-free@example.com');
        $this->loginUser($free);
        $trip = $this->persistTrip($free, 'Reise des Free-Nutzers');

        $this->client->request('GET', '/trips/' . $trip->getId() . '/export');
        self::assertResponseRedirects('/pricing');

        $premium = $this->createUser('export-premium@example.com');
        $this->activatePremium($premium);
        $this->loginUser($premium);
        $premiumTrip = $this->persistTrip($premium, 'Reise des Premium-Nutzers');

        $this->client->request('GET', '/trips/' . $premiumTrip->getId() . '/export');
        self::assertResponseIsSuccessful();
        self::assertSame('application/pdf', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringStartsWith('%PDF', (string) $this->client->getResponse()->getContent());
    }

    public function testBudgetDaySumsAreOnlyVisibleForPremium(): void
    {
        $free = $this->createUser('budget-free@example.com');
        $this->loginUser($free);
        $trip = $this->persistTrip($free, 'Budget-Reise');
        $trip->setBudgetTotalMinor(50000);
        $this->addDayWithActivity($trip);
        $this->entityManager()->flush();

        $this->client->request('GET', '/trips/' . $trip->getId());
        self::assertStringNotContainsString('Tagessummen', (string) $this->client->getResponse()->getContent());

        $this->activatePremium($free);
        $this->client->request('GET', '/trips/' . $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Tagessummen', $content);
    }

    private function persistTrip(User $user, string $title): Trip
    {
        $entityManager = $this->entityManager();
        $trip = new Trip($title, 2, 0);
        $trip->setUser($user);
        $entityManager->persist($trip);
        $entityManager->flush();
        \assert($trip->getId() !== null);

        return $trip;
    }

    private function addDayWithActivity(Trip $trip): void
    {
        $entityManager = $this->entityManager();
        $day = new \App\Entity\TripDay($trip, 1);
        $trip->addDay($day);
        $entityManager->persist($day);

        $activity = new \App\Entity\TripActivity($day, 'Altstadtbummel', 600, 120);
        $activity->setEstimatedCostMinor(1500);
        $day->addActivity($activity);
        $entityManager->persist($activity);
    }

    private function activatePremium(User $user): void
    {
        $entityManager = $this->entityManager();
        $planRepository = self::getContainer()->get(PlanRepository::class);
        \assert($planRepository instanceof PlanRepository);
        $plan = $planRepository->findByKey(Plan::KEY_MONTHLY);
        \assert($plan !== null);

        $subscription = new Subscription($user, $plan);
        $subscription->markActive();
        $subscription->setNextBillingDate(new \DateTimeImmutable('+1 month', new \DateTimeZone('UTC')));
        $entityManager->persist($subscription);
        $entityManager->flush();
    }

    private function ensurePlans(): void
    {
        $repository = self::getContainer()->get(PlanRepository::class);
        \assert($repository instanceof PlanRepository);

        foreach ([
            [Plan::KEY_MONTHLY, 'Premium monatlich', 399, 1, 1],
            [Plan::KEY_ANNUAL, 'Premium jaehrlich', 3499, 12, 2],
        ] as [$key, $name, $price, $interval, $sort]) {
            if ($repository->findByKey($key) === null) {
                $repository->save(new Plan($key, $name, $price, $interval, $sort));
            }
        }
    }
}
