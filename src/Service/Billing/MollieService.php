<?php

declare(strict_types=1);

namespace App\Service\Billing;

use App\Billing\Contract\MollieClientInterface;
use App\Billing\Dto\MolliePayment;
use App\Entity\Invoice;
use App\Entity\Plan;
use App\Entity\Subscription;
use App\Entity\User;
use App\Repository\InvoiceRepository;
use App\Repository\SubscriptionRepository;
use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * PB-3/PB-5: MollieService-Port aus GastroOS ohne Mandantenkontext.
 * - createCheckout: erste Zahlung (sequenceType first) plus Redirect.
 * - handleWebhook: Zahlung ausschliesslich ueber die Mollie-API verifizieren,
 *   kein Vertrauen auf Webhook-Payload; Betragspruefung gegen den Planpreis.
 * - Idempotenz: Aktivierung und Willkommens-Mail nur bei der ersten Zahlung,
 *   paymentId ist am Beleg eindeutig - doppelte Zustellung aendert nichts.
 * - handleFailedPayment: past_due, Hinweismail an den Nutzer, Alarm an den
 *   Betreiber (Log, GlitchTip-Alarmierung via MONITORING.md).
 */
final class MollieService
{
    public function __construct(
        private readonly MollieClientInterface $client,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly InvoiceRepository $invoiceRepository,
        private readonly UserRepository $userRepository,
        private readonly PremiumService $premiumService,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        private readonly string $senderEmail,
        private readonly string $defaultUri,
    ) {
    }

    /**
     * Startet den Checkout: legt den Mollie-Kunden bei Bedarf an, erzeugt
     * die erste Zahlung und gibt die Redirect-URL zurueck.
     */
    public function createCheckout(User $user, Plan $plan): string
    {
        $subscription = $this->subscriptionRepository->findByUser($user);
        if ($subscription instanceof Subscription && $subscription->getStatus() !== Subscription::STATUS_PENDING) {
            throw new \LogicException('Es existiert bereits ein Abo fuer dieses Konto.');
        }

        if (!$subscription instanceof Subscription) {
            $subscription = new Subscription($user, $plan);
        }
        $amountCents = $this->premiumService->priceCentsForPlan($plan);

        $customerId = $user->getMollieCustomerId();
        if ($customerId === null) {
            $customerId = $this->client->createCustomer(
                $user->getEmail(),
                $user->getEmail(),
                (string) $user->getId(),
            );
            $user->setMollieCustomerId($customerId);
            $this->userRepository->save($user);
        }

        $payment = $this->client->createFirstPayment(
            $customerId,
            $amountCents,
            sprintf('YourTrip Premium (%s)', $plan->getName()),
            $this->url('/premium/status'),
            $this->webhookUrl(),
        );

        $subscription->setMollieCustomerId($customerId);
        $this->subscriptionRepository->save($subscription);

        return $payment->checkoutUrl;
    }

    /**
     * Verarbeitet eine Webhook-Zustellung: laedt die Zahlung per API und
     * dispatcht an bezahlt/fehlgeschlagen. Wirft nie (Antwort bleibt 200),
     * Fehler korrigiert app:billing:sync taeglich.
     */
    public function handleWebhook(string $paymentId): void
    {
        try {
            $payment = $this->client->getPayment($paymentId);
        } catch (\Throwable $exception) {
            $this->logger->error('Mollie webhook: Zahlung nicht ladbar.', ['paymentId' => $paymentId, 'exception' => $exception->getMessage()]);

            return;
        }

        try {
            if ($payment->isPaid()) {
                $this->handlePaidPayment($payment);
            } elseif ($payment->isFailed()) {
                $this->handleFailedPayment($payment);
            }
        } catch (\Throwable $exception) {
            $this->logger->error('Mollie webhook: Verarbeitung fehlgeschlagen.', ['paymentId' => $paymentId, 'exception' => $exception->getMessage()]);
        }
    }

    public function handlePaidPayment(MolliePayment $payment): void
    {
        $subscription = $this->subscriptionRepository->findByMollieCustomerId($payment->customerId);
        if ($subscription === null) {
            $this->logger->error('Mollie webhook: Zahlung ohne Subscription.', ['paymentId' => $payment->id]);

            return;
        }

        if ($this->invoiceRepository->findByPaymentId($payment->id) !== null) {
            return;
        }

        $expectedCents = $this->premiumService->priceCentsForPlan($subscription->getPlan());
        if ($payment->amountCents !== $expectedCents) {
            $this->logger->error('Mollie webhook: Betrag passt nicht zum Planpreis.', [
                'paymentId' => $payment->id,
                'expectedCents' => $expectedCents,
                'actualCents' => $payment->amountCents,
            ]);

            return;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        if ($subscription->getStatus() === Subscription::STATUS_PENDING) {
            $this->activate($subscription, $payment, $now);
        } elseif ($subscription->getStatus() === Subscription::STATUS_ACTIVE) {
            $this->renew($subscription, $payment, $now);
        } else {
            $this->logger->info('Mollie webhook: Zahlung fuer nicht aktivierbares Abo ignoriert.', [
                'paymentId' => $payment->id,
                'status' => $subscription->getStatus(),
            ]);
        }
    }

    public function handleFailedPayment(MolliePayment $payment): void
    {
        $subscription = $this->subscriptionRepository->findByMollieCustomerId($payment->customerId);
        if ($subscription === null) {
            return;
        }

        $subscription->markPastDue();
        $this->subscriptionRepository->save($subscription);

        $this->logger->error('Premium-Zahlung fehlgeschlagen (Betreiber-Alarm, siehe MONITORING.md).', [
            'paymentId' => $payment->id,
            'userId' => $subscription->getUser()->getId(),
        ]);

        $this->send(
            $subscription->getUser(),
            'YourTrip: Premium-Zahlung fehlgeschlagen',
            "Hallo,\n\ndeine Premium-Zahlung konnte nicht abgebucht werden. "
            . "Bitte pruefe deine Zahlungsmethode im Mollie-Kundenportal oder buche erneut.\n\n"
            . "Dein Premium-Modus bleibt uebergangsweise aktiv, wir versuchen es erneut.\n",
        );
    }

    /**
     * Kuendigung zum Laufzeitende (Kuendigungsbutton-Pflicht nach dem
     * Gesetz fuer faire Verbrauchervertraege). Premium bleibt bis
     * nextBillingDate aktiv.
     */
    public function cancel(User $user): Subscription
    {
        $subscription = $this->subscriptionRepository->findByUser($user);
        if ($subscription === null) {
            throw new \LogicException('Kein Abo gefunden.');
        }

        if ($subscription->getStatus() !== Subscription::STATUS_ACTIVE
            && $subscription->getStatus() !== Subscription::STATUS_PAST_DUE) {
            throw new \LogicException('Nur ein aktives Abo kann gekuendigt werden.');
        }

        if ($subscription->getMollieSubscriptionId() !== null && $subscription->getMollieCustomerId() !== null) {
            $this->client->cancelSubscription($subscription->getMollieCustomerId(), $subscription->getMollieSubscriptionId());
        }

        $subscription->markCanceled(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $this->subscriptionRepository->save($subscription);

        $this->send(
            $user,
            'YourTrip: Premium-Kuendigung bestaetigt',
            "Hallo,\n\n deine Premium-Mitgliedschaft ist zum Laufzeitende gekuendigt. "
            . "Alle Premium-Funktionen bleiben dir bis zum Ende der gebuchten Laufzeit erhalten.\n",
        );

        return $subscription;
    }

    /**
     * PB-8: taegliche Synchronisation als Sicherheitsnetz. Gleicht den
     * Subscription-Status mit Mollie ab (z. B. Kuendigung auf Mollie-Seite).
     *
     * @return array{checked: int, canceled: int}
     */
    public function sync(): array
    {
        $checked = 0;
        $canceled = 0;

        foreach ($this->subscriptionRepository->findBillable() as $subscription) {
            if ($subscription->getMollieSubscriptionId() === null || $subscription->getMollieCustomerId() === null) {
                continue;
            }

            ++$checked;
            $status = $this->client->getSubscriptionStatus(
                $subscription->getMollieCustomerId(),
                $subscription->getMollieSubscriptionId(),
            );

            if ($status !== 'active' && $subscription->getStatus() !== Subscription::STATUS_CANCELED) {
                $subscription->markCanceled(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                $this->subscriptionRepository->save($subscription);
                ++$canceled;
            }
        }

        return ['checked' => $checked, 'canceled' => $canceled];
    }

    public function advanceNextBillingDate(\DateTimeImmutable $from, int $intervalMonths): \DateTimeImmutable
    {
        return $from->modify(sprintf('+%d months', $intervalMonths));
    }

    private function activate(Subscription $subscription, MolliePayment $payment, \DateTimeImmutable $now): void
    {
        $subscription->markActive();
        $subscription->setCurrentPeriodStart($now);
        $subscription->setNextBillingDate($this->advanceNextBillingDate($now, $subscription->getPlan()->getIntervalMonths()));

        $mandateId = $payment->mandateId;
        if ($mandateId === null && $subscription->getMollieCustomerId() !== null) {
            $mandateId = $this->client->firstValidMandateId($subscription->getMollieCustomerId());
        }
        $subscription->setMollieMandateId($mandateId);

        $subscriptionId = null;
        if ($mandateId !== null && $subscription->getMollieCustomerId() !== null) {
            $subscriptionId = $this->client->createSubscription(
                $subscription->getMollieCustomerId(),
                $mandateId,
                $this->premiumService->priceCentsForPlan($subscription->getPlan()),
                $subscription->getPlan()->getIntervalMonths(),
                sprintf('YourTrip Premium (%s)', $subscription->getPlan()->getName()),
                $this->webhookUrl(),
            );
        }
        $subscription->setMollieSubscriptionId($subscriptionId);
        $this->subscriptionRepository->save($subscription);

        \assert($subscription->getNextBillingDate() instanceof \DateTimeImmutable);
        $this->createInvoice($subscription, $payment, $now, $now, $subscription->getNextBillingDate());

        $this->send(
            $subscription->getUser(),
            'Willkommen bei YourTrip Premium',
            "Hallo,\n\nwillkommen bei YourTrip Premium! Dein Premium-Modus ist ab jetzt aktiv.\n"
            . "Alle Premium-Funktionen (mehr KI-Reiseentwuerfe, unbegrenzte Reisen und Companion, "
            . "PDF-Export und erweitertes Budget-Tracking) stehen dir ab sofort zur Verfuegung.\n"
            . "Belege findest du in deinem Konto unter Premium-Belege.\n",
        );
    }

    private function renew(Subscription $subscription, MolliePayment $payment, \DateTimeImmutable $now): void
    {
        $periodStart = $subscription->getNextBillingDate() ?? $now;
        $next = $this->advanceNextBillingDate($periodStart, $subscription->getPlan()->getIntervalMonths());
        $subscription->setNextBillingDate($next);
        $this->subscriptionRepository->save($subscription);

        $this->createInvoice($subscription, $payment, $now, $periodStart, $next);
    }

    private function createInvoice(
        Subscription $subscription,
        MolliePayment $payment,
        \DateTimeImmutable $issuedAt,
        \DateTimeImmutable $periodStart,
        \DateTimeImmutable $periodEnd,
    ): void {
        $number = $this->invoiceRepository->nextNumber($issuedAt);
        $invoice = new Invoice(
            $subscription,
            $number,
            $payment->amountCents,
            $payment->id,
            $issuedAt,
            $periodStart,
            $periodEnd,
        );
        $this->invoiceRepository->save($invoice);
    }

    private function webhookUrl(): string
    {
        return $this->url('/billing/webhook');
    }

    private function url(string $path): string
    {
        return rtrim($this->defaultUri, '/') . $path;
    }

    private function send(User $user, string $subject, string $text): void
    {
        $email = (new Email())
            ->from($this->senderEmail)
            ->to($user->getEmail())
            ->subject($subject)
            ->text($text);

        $this->mailer->send($email);
    }
}
