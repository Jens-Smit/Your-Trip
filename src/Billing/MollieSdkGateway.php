<?php

declare(strict_types=1);

namespace App\Billing;

use App\Billing\Contract\MollieClientInterface;
use App\Billing\Dto\MolliePayment;
use Mollie\Api\MollieApiClient;
use Mollie\Api\Resources\Payment;

/**
 * PB-3: Produktionadapter auf das offizielle Mollie-SDK
 * (mollie/mollie-api-php ^3.9). Datenminimierung: Name, E-Mail und die
 * userId als Metadatum; keine Reise- oder Planungsdaten.
 * Testmodus-Disziplin (PB-H-2): dev/test/CI laufen mit Test-Key oder Mock;
 * die Produktion bleibt bis zur Betreiber-Freigabe im Testmodus.
 */
final class MollieSdkGateway implements MollieClientInterface
{
    private const string CURRENCY = 'EUR';

    /** @var list<string> */
    private const PAYMENT_METHODS = ['creditcard', 'sepa', 'ideal'];

    private readonly MollieApiClient $client;

    public function __construct(
        private readonly string $apiKey,
        private readonly bool $testmode,
    ) {
        $this->client = new MollieApiClient();
    }

    /**
     * Der Key wird erst beim ersten echten API-Aufruf benoetigt: Seiten wie
     * /pricing muessen auch ohne konfigurierten Key (Testmodus, E2E, Dev)
     * rendern koennen; erst Checkout/Webhook schlagen kontrolliert fehl.
     */
    private function connect(): void
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException('MOLLIE_API_KEY ist nicht gesetzt (PB-H-1).');
        }

        $this->client->setApiKey($this->apiKey);
    }

    public function createCustomer(string $name, string $email, string $metadataUserId): string
    {
        $this->connect();
        $customer = $this->client->customers->create([
            'name' => $name,
            'email' => $email,
            'metadata' => ['user_id' => $metadataUserId],
        ], $this->testmode);

        return $customer->id;
    }

    public function createFirstPayment(
        string $customerId,
        int $amountCents,
        string $description,
        string $returnUrl,
        string $webhookUrl,
    ): MolliePayment {
        $this->connect();
        $payment = $this->client->payments->create([
            'amount' => [
                'currency' => self::CURRENCY,
                'value' => self::formatAmount($amountCents),
            ],
            'customerId' => $customerId,
            'sequenceType' => 'first',
            'description' => $description,
            'redirectUrl' => $returnUrl,
            'webhookUrl' => $webhookUrl,
            'method' => self::PAYMENT_METHODS,
        ], [], $this->testmode);

        return self::toDto($payment);
    }

    public function getPayment(string $paymentId): MolliePayment
    {
        $this->connect();
        $payment = $this->client->payments->get($paymentId, [], $this->testmode);

        return self::toDto($payment);
    }

    public function createSubscription(
        string $customerId,
        string $mandateId,
        int $amountCents,
        int $intervalMonths,
        string $description,
        string $webhookUrl,
    ): string {
        $this->connect();
        $subscription = $this->client->subscriptions->createForId($customerId, [
            'amount' => [
                'currency' => self::CURRENCY,
                'value' => self::formatAmount($amountCents),
            ],
            'interval' => sprintf('%d months', $intervalMonths),
            'mandateId' => $mandateId,
            'description' => $description,
            'webhookUrl' => $webhookUrl,
        ], $this->testmode);

        return $subscription->id;
    }

    public function cancelSubscription(string $customerId, string $subscriptionId): void
    {
        $this->connect();
        $this->client->subscriptions->cancelForId($customerId, $subscriptionId, $this->testmode);
    }

    public function getSubscriptionStatus(string $customerId, string $subscriptionId): string
    {
        $this->connect();
        $subscription = $this->client->subscriptions->getForId($customerId, $subscriptionId, $this->testmode);

        return (string) $subscription->status;
    }

    public function firstValidMandateId(string $customerId): ?string
    {
        $this->connect();
        $collection = $this->client->mandates->pageForId($customerId, null, 250, $this->testmode);

        /** @var list<\Mollie\Api\Resources\Mandate> $mandates */
        $mandates = iterator_to_array($collection);

        foreach ($mandates as $mandate) {
            if ($mandate->status === 'valid') {
                return $mandate->id;
            }
        }

        return null;
    }

    private static function formatAmount(int $amountCents): string
    {
        return sprintf('%.2f', $amountCents / 100);
    }

    private static function toDto(Payment $payment): MolliePayment
    {
        /** @var string $amountValue */
        $amountValue = $payment->amount->value ?? '0.00';
        /** @var string $checkoutUrl */
        $checkoutUrl = $payment->getCheckoutUrl() ?? '';

        return new MolliePayment(
            (string) $payment->id,
            (string) $payment->status,
            (int) round(((float) $amountValue) * 100),
            (string) ($payment->customerId ?? ''),
            isset($payment->mandateId) ? (string) $payment->mandateId : null,
            $checkoutUrl,
        );
    }
}
