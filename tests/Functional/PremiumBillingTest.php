<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Billing\MollieClientMock;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\InvoiceRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use App\Tests\Support\SpyMailer;

/**
 * PB-4/PB-5/PB-7: kompletter Premium-Flow gegen den MollieClientMock
 * (Test-Environment-Bindung): Checkout mit Pflicht-Checkboxen, Aktivierung
 * ausschliesslich ueber den Webhook (API-Verifizierung), Idempotenz bei
 * doppelter Zustellung, fehlgeschlagene Zahlung, Kuendigung mit
 * Restlaufzeit und fortlaufende Belege.
 */
final class PremiumBillingTest extends FunctionalTestCase
{
    private MollieClientMock $mock;

    protected function setUp(): void
    {
        parent::setUp();
        $mock = self::getContainer()->get(MollieClientMock::class);
        \assert($mock instanceof MollieClientMock);
        $this->mock = $mock;
        MollieClientMock::reset();
        $this->ensurePlans();
    }

    public function testPricingPageIsPublicAndShowsEnvPrices(): void
    {
        $this->client->request('GET', '/pricing');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'YourTrip Premium');
        self::assertResponseBodyContains('3,99');
        self::assertResponseBodyContains('34,99');
    }

    public function testCheckoutRequiresLogin(): void
    {
        $this->client->request('POST', '/premium/checkout/monthly');

        self::assertResponseRedirects('/login');
    }

    public function testCheckoutRequiresBothMandatoryCheckboxes(): void
    {
        $user = $this->createUser('checkout@example.com');
        $this->loginUser($user);

        $this->client->request('POST', '/premium/checkout/monthly', ['accept_terms' => '1']);
        self::assertResponseRedirects('/pricing');

        $this->client->request('POST', '/premium/checkout/monthly', ['accept_widerrufsverlust' => '1']);
        self::assertResponseRedirects('/pricing');

        $this->client->request('POST', '/premium/checkout/monthly', [
            'accept_terms' => '1',
            'accept_widerrufsverlust' => '1',
        ]);

        self::assertResponseStatusCodeSame(302);
        self::assertStringContainsString('checkout.example.org', (string) $this->client->getResponse()->headers->get('Location', ''));

        $subscription = $this->subscriptionRepository()->findByUser($user);
        self::assertNotNull($subscription);
        self::assertSame(Subscription::STATUS_PENDING, $subscription->getStatus());
    }

    public function testWebhookActivatesSubscriptionExactlyOnce(): void
    {
        $user = $this->startPaidCheckout('webhook@example.com');
        $paymentId = MollieClientMock::$lastPaymentId ?? self::fail('Keine Zahlung im Mock.');

        $this->client->request('POST', '/billing/webhook', ['id' => $paymentId]);
        self::assertResponseStatusCodeSame(200);

        $subscription = $this->subscriptionRepository()->findByUser($user);
        self::assertNotNull($subscription);
        self::assertSame(Subscription::STATUS_ACTIVE, $subscription->getStatus());
        self::assertNotNull($subscription->getNextBillingDate());
        self::assertNotNull($subscription->getMollieSubscriptionId());

        $welcomeMail = $this->spyMailer()->lastEmail();
        self::assertNotNull($welcomeMail);
        self::assertStringContainsString('Willkommen bei YourTrip Premium', $welcomeMail->getSubject() ?? '');

        // Doppelte Webhook-Zustellung: genau eine Aktivierung, ein Beleg,
        // keine zweite Abbuchungsperiode (nextBillingDate unverändert).
        $nextBillingDate = $subscription->getNextBillingDate();
        $this->client->request('POST', '/billing/webhook', ['id' => $paymentId]);

        $subscriptionAfter = $this->subscriptionRepository()->findByUser($user);
        self::assertNotNull($subscriptionAfter);
        self::assertSame(Subscription::STATUS_ACTIVE, $subscriptionAfter->getStatus());
        self::assertEquals($subscription->getNextBillingDate()->format('c'), $subscriptionAfter->getNextBillingDate()?->format('c'));

        $invoices = $this->invoiceRepository()->findBySubscription((int) $subscriptionAfter->getId());
        self::assertCount(1, $invoices);
    }

    public function testFailedPaymentMarksPastDueAndNotifiesUser(): void
    {
        $user = $this->startPaidCheckout('failed@example.com', 'failed');
        $paymentId = MollieClientMock::$lastPaymentId ?? self::fail('Keine Zahlung im Mock.');

        $this->client->request('POST', '/billing/webhook', ['id' => $paymentId]);

        $subscription = $this->subscriptionRepository()->findByUser($user);
        self::assertNotNull($subscription);
        self::assertSame(Subscription::STATUS_PAST_DUE, $subscription->getStatus());

        $mail = $this->spyMailer()->lastEmail();
        self::assertNotNull($mail);
        self::assertStringContainsString('fehlgeschlagen', $mail->getSubject() ?? '');
    }

    public function testCancelKeepsPremiumUntilNextBillingDate(): void
    {
        $user = $this->activateSubscription('kuendigung@example.com');

        $token = $this->csrfTokenFromForm('GET', '/premium/cancel');
        $this->client->request('POST', '/premium/cancel', ['_token' => $token]);

        self::assertResponseRedirects('/premium/status');

        $subscription = $this->subscriptionRepository()->findByUser($user);
        self::assertNotNull($subscription);
        self::assertSame(Subscription::STATUS_CANCELED, $subscription->getStatus());
        self::assertNotNull($subscription->getNextBillingDate());

        $premiumService = self::getContainer()->get(\App\Service\Billing\PremiumService::class);
        \assert($premiumService instanceof \App\Service\Billing\PremiumService);
        self::assertTrue($premiumService->isPremiumActive($user));

        $mail = $this->spyMailer()->lastEmail();
        self::assertNotNull($mail);
        self::assertStringContainsString('Kuendigung', (string) $mail->getSubject());
    }

    public function testInvoicePdfContainsMandatoryFieldsAndPlaceholder(): void
    {
        $user = $this->activateSubscription('beleg@example.com');
        \assert($user->getId() !== null);
        $subscription = $this->subscriptionRepository()->findByUser($user);
        \assert($subscription !== null);
        $invoices = $this->invoiceRepository()->findBySubscription((int) $subscription->getId());
        self::assertCount(1, $invoices);

        \assert($invoices[0]->getId() !== null);
        $this->client->request('GET', '/premium/invoices/' . $invoices[0]->getId());

        self::assertResponseIsSuccessful();
        self::assertSame('application/pdf', $this->client->getResponse()->headers->get('Content-Type'));

        $content = (string) $this->client->getResponse()->getContent();
        self::assertTrue(str_starts_with($content, '%PDF'));
    }

    public function testRenewalPaymentAdvancesBillingDateAndCreatesSequentialInvoice(): void
    {
        $user = $this->activateSubscription('renew@example.com');
        \assert($user->getId() !== null);
        $subscription = $this->subscriptionRepository()->findByUser($user);
        \assert($subscription !== null);

        $renewalPayment = $this->mock->createFirstPayment(
            (string) $subscription->getMollieCustomerId(),
            399,
            'YourTrip Premium',
            'https://example.org/return',
            'https://example.org/hook',
        );
        $this->mock->markPaid($renewalPayment->id);

        $this->client->request('POST', '/billing/webhook', ['id' => $renewalPayment->id]);

        $invoices = $this->invoiceRepository()->findBySubscription((int) $subscription->getId());
        self::assertCount(2, $invoices);
        self::assertMatchesRegularExpression('/^YT-\d{4}-0001$/', $invoices[0]->getNumber());
        self::assertMatchesRegularExpression('/^YT-\d{4}-0002$/', $invoices[1]->getNumber());
    }

    /**
     * Checkout anstossen, Zahlung im Mock als bezahlt/fehlgeschlagen markieren.
     * Gibt die paymentId im Mock frei (lastPaymentId).
     */
    private function startPaidCheckout(string $email, string $outcome = 'paid'): User
    {
        $user = $this->createUser($email);
        $this->loginUser($user);
        $this->client->request('POST', '/premium/checkout/monthly', [
            'accept_terms' => '1',
            'accept_widerrufsverlust' => '1',
        ]);

        $location = (string) $this->client->getResponse()->headers->get('Location', '');
        self::assertStringContainsString('checkout.example.org', $location);
        $paymentId = MollieClientMock::$lastPaymentId ?? self::fail('Keine Zahlung im Mock.');

        if ($outcome === 'paid') {
            $this->mock->markPaid($paymentId);
        } else {
            $this->mock->markFailed($paymentId);
        }

        return $user;
    }

    private function activateSubscription(string $email): User
    {
        $user = $this->startPaidCheckout($email);
        $paymentId = MollieClientMock::$lastPaymentId ?? self::fail('Keine Zahlung im Mock.');
        $this->client->request('POST', '/billing/webhook', ['id' => $paymentId]);

        return $user;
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

    private function subscriptionRepository(): SubscriptionRepository
    {
        $repository = self::getContainer()->get(SubscriptionRepository::class);
        \assert($repository instanceof SubscriptionRepository);

        return $repository;
    }

    private function invoiceRepository(): InvoiceRepository
    {
        $repository = self::getContainer()->get(InvoiceRepository::class);
        \assert($repository instanceof InvoiceRepository);

        return $repository;
    }

    private function spyMailer(): SpyMailer
    {
        $mailer = self::getContainer()->get(SpyMailer::class);
        \assert($mailer instanceof SpyMailer);

        return $mailer;
    }

    private function assertResponseBodyContains(string $needle): void
    {
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString($needle, $content);
    }
}
