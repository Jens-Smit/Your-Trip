<?php

declare(strict_types=1);

namespace App\Service\Billing;

use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\SubscriptionRepository;

/**
 * PB-6: Feature-Gates des Premium-Tarifs. Freemium statt Vollgating:
 * der Free-Tier bleibt vollstaendig nutzbar, Premium schaltet zusaetzliche
 * Kapazitaet und Funktionen frei. canceled behaelt Premium bis zum Ende
 * der Restlaufzeit (nextBillingDate); past_due behaelt Premium waehrend
 * der Mahnphase.
 */
final class PremiumService
{
    /** PB-6: Companion-Fragen je Tag im Free-Tier (Premium unbegrenzt). */
    public const int COMPANION_FREE_DAILY_LIMIT = 20;

    public function __construct(
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly int $priceMonthlyCents,
        private readonly int $priceAnnualCents,
        private readonly int $freeMaxTrips,
        private readonly int $dailyAiGenerations,
    ) {
    }

    public function isPremiumActive(User $user, ?\DateTimeImmutable $now = null): bool
    {
        $subscription = $this->subscriptionRepository->findByUser($user);
        if ($subscription === null) {
            return false;
        }

        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        if ($subscription->getStatus() === Subscription::STATUS_ACTIVE
            || $subscription->getStatus() === Subscription::STATUS_PAST_DUE) {
            return true;
        }

        if ($subscription->getStatus() === Subscription::STATUS_CANCELED) {
            return $subscription->getNextBillingDate() !== null
                && $subscription->getNextBillingDate() > $now;
        }

        return false;
    }

    /**
     * Wirksamer Preis je Plan zur Laufzeit aus Konfiguration (Env), nicht
     * aus dem Entity-Werkwert: die Preisfindung bleibt beim Betreiber.
     */
    public function priceCentsForPlan(Plan $plan): int
    {
        if ($plan->getKey() === Plan::KEY_MONTHLY) {
            return $this->priceMonthlyCents;
        }

        if ($plan->getKey() === Plan::KEY_ANNUAL) {
            return $this->priceAnnualCents;
        }

        throw new \InvalidArgumentException(sprintf('Unbekannter Plan: %s', $plan->getKey()));
    }

    public function monthlyComparisonCents(): int
    {
        return (int) round($this->priceAnnualCents / 12);
    }

    public function priceMonthlyCents(): int
    {
        return $this->priceMonthlyCents;
    }

    public function priceAnnualCents(): int
    {
        return $this->priceAnnualCents;
    }

    public function freeMaxTrips(): int
    {
        return $this->freeMaxTrips;
    }

    public function dailyAiGenerations(): int
    {
        return $this->dailyAiGenerations;
    }

    public function companionDailyLimit(?User $user): ?int
    {
        if ($user !== null && $this->isPremiumActive($user)) {
            return null;
        }

        return self::COMPANION_FREE_DAILY_LIMIT;
    }
}
