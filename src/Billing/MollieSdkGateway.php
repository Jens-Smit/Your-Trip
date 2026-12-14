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
        string $apiKey,
        private readonly bool $testmode,
    ) {
        if ($apiKey === '') {
            throw new \RuntimeException('MOLLIE_API_KEY ist nicht gesetzt (PB-H-1).');
        }

        $this->client = new MollieApiClient();
        $this->client->setApiKey($apiKey);
    }

    public function createCustomer(string $name, string $email, string $metadataUserId): string
    {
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
        $this->client->subscriptions->cancelForId($customerId, $subscriptionId, $this->testmode);
    }

    public function getSubscriptionStatus(string $customerId, string $subscriptionId): string
    {
        $subscription = $this->client->subscriptions->getForId($customerId, $subscriptionId, $this->testmode);

        return (string) $subscription->status;
    }

    public function firstValidMandateId(string $customerId): ?string
    {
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
