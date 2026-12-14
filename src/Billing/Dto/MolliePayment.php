<?php

declare(strict_types=1);

namespace App\Billing\Dto;

/**
 * PB-3: Normalisierte Sicht auf eine Mollie-Zahlung. Der Webhook verifiziert
 * Zahlungen ausschließlich über die API (dieser Wert), nie aus dem Payload.
 */
final class MolliePayment
{
    public function __construct(
        public readonly string $id,
        public readonly string $status,
        public readonly int $amountCents,
        public readonly string $customerId,
        public readonly ?string $mandateId,
        public readonly string $checkoutUrl,
    ) {
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isFailed(): bool
    {
        return \in_array($this->status, ['failed', 'canceled', 'expired'], true);
    }
}
