<?php

declare(strict_types=1);

namespace App\Affiliate;

/**
 * Non-secret settings and decrypted secrets of a partner integration.
 */
final class PartnerCredentials
{
    /**
     * @param array<string, string> $settings
     * @param array<string, string> $secrets
     */
    public function __construct(
        public readonly array $settings = [],
        public readonly array $secrets = [],
    ) {
    }

    public function setting(string $key): ?string
    {
        $value = $this->settings[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function secret(string $key): ?string
    {
        $value = $this->secrets[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
