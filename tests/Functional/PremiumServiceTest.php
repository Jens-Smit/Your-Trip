<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\SubscriptionRepository;
use App\Service\Billing\PremiumService;

/**
 * PB-6: Restlaufzeit- und Gate-Logik des Premium-Tarifs gegen die echte
 * Subscription-Tabelle (SubscriptionRepository ist final und wird nicht
 * gedoppelt; Projektstil ist der DB-gestuetzte Funktionstest).
 */
final class PremiumServiceTest extends FunctionalTestCase
{
    private PremiumService $premiumService;
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $service = self::getContainer()->get(PremiumService::class);
        \assert($service instanceof PremiumService);
        $this->premiumService = $service;

        $entityManager = $this->entityManager();
        $this->plan = new Plan(Plan::KEY_MONTHLY, 'Premium monatlich', 399, 1, 1);
        $entityManager->persist($this->plan);
        $entityManager->flush();
    }

    public function testUserWithoutSubscriptionIsNotPremium(): void
    {
        $user = $this->createUser('free@example.com');

        self::assertFalse($this->premiumService->isPremiumActive($user));
    }

    public function testCanceledKeepsPremiumUntilNextBillingDate(): void
    {
        $now = new \DateTimeImmutable('2026-06-15 00:00:00', new \DateTimeZone('UTC'));
        $user = $this->createUser('gekuendigt@example.com');

        $subscription = $this->persistSubscription($user, Subscription::STATUS_CANCELED, $now->modify('+16 days'));

        self::assertTrue($this->premiumService->isPremiumActive($user, $now), 'Restlaufzeit muss Premium bleiben.');
        self::assertFalse($this->premiumService->isPremiumActive($user, $now->modify('+17 days')));

        $subscription->markCanceled($now->modify('-30 days'));
        $subscription->setNextBillingDate($now->modify('-10 days'));
        $this->repository()->save($subscription);
        self::assertFalse($this->premiumService->isPremiumActive($user, $now), 'Abgelaufene Kuendigung ist nicht Premium.');
    }

    public function testPendingIsNotPremiumAndActiveIsPremium(): void
    {
        $now = new \DateTimeImmutable('2026-06-15', new \DateTimeZone('UTC'));
        $pending = $this->createUser('pending@example.com');
        $this->persistSubscription($pending, Subscription::STATUS_PENDING, null);

        self::assertFalse($this->premiumService->isPremiumActive($pending, $now));

        $active = $this->createUser('aktiv@example.com');
        $this->persistSubscription($active, Subscription::STATUS_ACTIVE, $now->modify('+15 days'));

        self::assertTrue($this->premiumService->isPremiumActive($active, $now));
    }

    public function testPricesComeFromConfigurationNotEntity(): void
    {
        $plan = new Plan(Plan::KEY_MONTHLY, 'Premium monatlich', 999, 1, 1);

        self::assertSame(399, $this->premiumService->priceCentsForPlan($plan), 'Preis aus Env, nicht Entity-Werkwert.');
        self::assertSame(292, $this->premiumService->monthlyComparisonCents());
        self::assertSame(3, $this->premiumService->freeMaxTrips());
        self::assertSame(100, $this->premiumService->dailyAiGenerations());
    }

    public function testCompanionLimitIsUnlimitedForPremiumAndCappedForFree(): void
    {
        $active = $this->createUser('limit-aktiv@example.com');
        $this->persistSubscription($active, Subscription::STATUS_ACTIVE, null);

        self::assertNull($this->premiumService->companionDailyLimit($active));

        $free = $this->createUser('limit-free@example.com');
        self::assertSame(PremiumService::COMPANION_FREE_DAILY_LIMIT, $this->premiumService->companionDailyLimit($free));
    }

    private function persistSubscription(User $user, string $status, ?\DateTimeImmutable $nextBillingDate): Subscription
    {
        $entityManager = $this->entityManager();

        $subscription = new Subscription($user, $this->plan);
        $subscription->setNextBillingDate(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        if ($status === Subscription::STATUS_ACTIVE) {
            $subscription->markActive();
        } elseif ($status === Subscription::STATUS_CANCELED) {
            $subscription->markCanceled(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        }

        if ($nextBillingDate !== null) {
            $subscription->setNextBillingDate($nextBillingDate);
        }

        $entityManager->persist($subscription);
        $entityManager->flush();

        return $subscription;
    }

    private function repository(): SubscriptionRepository
    {
        $repository = self::getContainer()->get(SubscriptionRepository::class);
        \assert($repository instanceof SubscriptionRepository);

        return $repository;
    }
}
