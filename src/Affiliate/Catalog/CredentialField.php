<?php

declare(strict_types=1);

namespace App\Affiliate\Catalog;

/**
 * Description of one partner configuration field. Fields marked secret are
 * encrypted at rest and never returned in plaintext after saving.
 */
final class CredentialField
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly bool $secret,
        public readonly bool $required,
        public readonly string $help = '',
    ) {
    }
}
