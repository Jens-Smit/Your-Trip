<?php

declare(strict_types=1);

namespace App\Affiliate\ValueObject;

/**
 * Result of a link builder run. Version allows tracing which builder
 * logic produced a stored affiliate URL.
 */
final class GeneratedAffiliateLink
{
    public function __construct(
        public readonly string $affiliateUrl,
        public readonly string $linkType,
        public readonly string $builderVersion,
    ) {
    }
}
