<?php

declare(strict_types=1);

namespace App\Billing\Contract;

use App\Billing\Dto\MolliePayment;

/**
 * PB-3: Port zum Mollie-SDK (kein Mandantenkontext, User statt Company).
 * Produktion: MollieSdkGateway (mollie/mollie-api-php ^3.9, offizielles SDK).
 * Tests/Entwicklung: MollieClientMock (GastroOS-Muster, deterministisch).
 */
interface MollieClientInterface
{
    /** @return string Mollie-Kunden-ID (cst_...) */
    public function createCustomer(string $name, string $email, string $metadataUserId): string;

    /**
     * Erste Zahlung (sequenceType first), Redirect auf Mollie Hosted Checkout.
     * Zahlungsmethoden sind auf mandatfaehige Verfahren beschraenkt
     * (Kreditkarte, SEPA-Lastschrift, iDEAL); PayPal unterstuetzt keine
     * Mollie-Abonnements und bleibt fuer den Abo-Launch deaktiviert.
     */
    public function createFirstPayment(
        string $customerId,
        int $amountCents,
        string $description,
        string $returnUrl,
        string $webhookUrl,
    ): MolliePayment;

    public function getPayment(string $paymentId): MolliePayment;

    /** @return string Mollie-Abonnement-ID (sub_...) */
    public function createSubscription(
        string $customerId,
        string $mandateId,
        int $amountCents,
        int $intervalMonths,
        string $description,
        string $webhookUrl,
    ): string;

    /** Kuendigt das Mollie-Abonnement zum Laufzeitende (Restlaufzeit bleibt). */
    public function cancelSubscription(string $customerId, string $subscriptionId): void;

    /** @return string Status des Mollie-Abonnements (active, canceled, ...) */
    public function getSubscriptionStatus(string $customerId, string $subscriptionId): string;

    /** @return string|null Erstes gueltiges Mandat des Kunden oder null */
    public function firstValidMandateId(string $customerId): ?string;
}
