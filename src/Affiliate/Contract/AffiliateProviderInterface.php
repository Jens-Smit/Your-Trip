<?php

declare(strict_types=1);

namespace App\Affiliate\Contract;

/**
 * One affiliate network or direct partner program integration.
 */
interface AffiliateProviderInterface
{
    /**
     * Unique adapter key, matches the partner catalog network key.
     *
     * @return non-empty-string
     */
    public function key(): string;

    /**
     * Human-readable name of the network/program integration.
     */
    public function label(): string;
}
