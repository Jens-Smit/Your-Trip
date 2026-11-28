<?php

declare(strict_types=1);

namespace App\Affiliate;

use App\Affiliate\Contract\AffiliateNetworkAdapterInterface;

/**
 * Registry of all registered network adapters (tagged app.affiliate.adapter).
 */
final class AffiliateAdapterRegistry
{
    /**
     * @param iterable<AffiliateNetworkAdapterInterface> $adapters tagged with app.affiliate.adapter
     */
    public function __construct(
        private readonly iterable $adapters = [],
    ) {
    }

    public function find(string $networkKey): ?AffiliateNetworkAdapterInterface
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->key() === $networkKey) {
                return $adapter;
            }
        }

        return null;
    }
}
