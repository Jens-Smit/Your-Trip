<?php

declare(strict_types=1);

namespace App\Billing;

use App\Billing\Contract\MollieClientInterface;
use App\Billing\Dto\MolliePayment;

/**
 * PB-3: deterministischer Mock des Mollie-Clients (GastroOS-Muster
 * MollieClientMock). Wird im Test-Environment als Implementierung des
 * MollieClientInterface gebunden; Tests steuern die Zahlungsergebnisse
 * ueber markPaid()/markFailed(). Der Zustand ist bewusst statisch, weil
 * der Test-Kernel zwischen Requests neu bootet (Services werden
 * zurueckgesetzt) - so bleibt der Mock ueber den Webhook-Request hinweg
 * konsistent. reset() stellt die Isolation zwischen Tests her.
 *
 * @internal fuer Tests und lokale Entwicklung
 */
final class MollieClientMock implements MollieClientInterface
{
    private static int $sequence = 0;

    /** @var array<string, array{status: string, customerId: string, amountCents: int, mandateId: string|null}> */
    private static array $payments = [];

    /** @var array<string, string> customerId => mandateId */
    private static array $mandates = [];

    /** @var array<string, string> subscriptionId => status */
    private static array $subscriptions = [];

    /** @var list<string> "customerId|subscriptionId" */
    private static array $activeSubscriptions = [];

    /** @internal Test-Hook: zuletzt erzeugte paymentId */
    public static ?string $lastPaymentId = null;

    public static function reset(): void
    {
        self::$sequence = 0;
        self::$lastPaymentId = null;
        self::$payments = [];
        self::$mandates = [];
        self::$subscriptions = [];
        self::$activeSubscriptions = [];
    }

    public function createCustomer(string $name, string $email, string $metadataUserId): string
    {
        ++self::$sequence;

        return sprintf('cst_mock_%d', self::$sequence);
    }

    public function createFirstPayment(
        string $customerId,
        int $amountCents,
        string $description,
        string $returnUrl,
        string $webhookUrl,
    ): MolliePayment {
        ++self::$sequence;
        $paymentId = sprintf('tr_mock_%d', self::$sequence);
        self::$payments[$paymentId] = [
            'status' => 'open',
            'customerId' => $customerId,
            'amountCents' => $amountCents,
            'mandateId' => null,
        ];
        self::$lastPaymentId = $paymentId;

        return $this->getPayment($paymentId);
    }

    public function getPayment(string $paymentId): MolliePayment
    {
        $payment = self::$payments[$paymentId] ?? null;
        if ($payment === null) {
            throw new \InvalidArgumentException(sprintf('Unbekannte Zahlung: %s', $paymentId));
        }

        return new MolliePayment(
            $paymentId,
            $payment['status'],
            $payment['amountCents'],
            $payment['customerId'],
            $payment['mandateId'],
            sprintf('https://checkout.example.org/%s', $paymentId),
        );
    }

    public function createSubscription(
        string $customerId,
        string $mandateId,
        int $amountCents,
        int $intervalMonths,
        string $description,
        string $webhookUrl,
    ): string
    {
        ++self::$sequence;
        $subscriptionId = sprintf('sub_mock_%d', self::$sequence);
        self::$subscriptions[$subscriptionId] = 'active';
        self::$activeSubscriptions[] = sprintf('%s|%s', $customerId, $subscriptionId);

        return $subscriptionId;
    }

    public function cancelSubscription(string $customerId, string $subscriptionId): void
    {
        if (!\in_array(sprintf('%s|%s', $customerId, $subscriptionId), self::$activeSubscriptions, true)) {
            throw new \InvalidArgumentException('Unbekanntes Abonnement.');
        }

        self::$subscriptions[$subscriptionId] = 'canceled';
    }

    public function getSubscriptionStatus(string $customerId, string $subscriptionId): string
    {
        return self::$subscriptions[$subscriptionId] ?? 'canceled';
    }

    public function firstValidMandateId(string $customerId): ?string
    {
        return self::$mandates[$customerId] ?? null;
    }

    /** Test-Hook: Zahlung als bezahlt markieren (inklusive Mandatsanlegung). */
    public function markPaid(string $paymentId): void
    {
        $payment = self::$payments[$paymentId] ?? null;
        if ($payment === null) {
            throw new \InvalidArgumentException(sprintf('Unbekannte Zahlung: %s', $paymentId));
        }

        $mandateId = sprintf('mdt_mock_%s', $paymentId);
        self::$mandates[$payment['customerId']] = $mandateId;
        $payment['status'] = 'paid';
        $payment['mandateId'] = $mandateId;
        self::$payments[$paymentId] = $payment;
    }

    /** Test-Hook: Zahlung als fehlgeschlagen markieren. */
    public function markFailed(string $paymentId): void
    {
        $payment = self::$payments[$paymentId] ?? null;
        if ($payment === null) {
            throw new \InvalidArgumentException(sprintf('Unbekannte Zahlung: %s', $paymentId));
        }

        $payment['status'] = 'failed';
        self::$payments[$paymentId] = $payment;
    }
}
