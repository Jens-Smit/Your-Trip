<?php

declare(strict_types=1);

namespace App\Affiliate\Catalog;

/**
 * Catalog definition of an affiliate partner candidate.
 *
 * Registration, contract acceptance and approval always happen manually at the
 * partner itself. This entry only documents the official registration page,
 * the operator checklist and which configuration values YourTrip expects
 * after the partner granted access.
 */
final class PartnerCatalogEntry
{
    /**
     * @param list<string> $checklist
     * @param array<string, CredentialField> $credentialFields
     * @param list<string> $linkModes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $network,
        public readonly ?string $registrationUrl,
        public readonly ?string $docsUrl,
        public readonly array $checklist,
        public readonly array $credentialFields,
        public readonly array $linkModes,
        public readonly string $notes,
    ) {
    }

    public function requiresCredentials(): bool
    {
        return $this->credentialFields !== [];
    }

    public function credentialField(string $key): ?CredentialField
    {
        return $this->credentialFields[$key] ?? null;
    }
}
