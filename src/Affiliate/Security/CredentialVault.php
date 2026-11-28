<?php

declare(strict_types=1);

namespace App\Affiliate\Security;

use App\Affiliate\Catalog\PartnerCatalog;
use App\Affiliate\PartnerCredentials;
use App\Entity\AffiliatePartner;

/**
 * Stores partner credentials: non-secret settings in the partner's settings
 * JSON column, secret values AES-256-GCM encrypted in the secrets column.
 * Secrets are never returned in plaintext for display; use mask() instead.
 */
final class CredentialVault
{
    public function __construct(
        private readonly SecretCipher $cipher,
        private readonly PartnerCatalog $catalog,
    ) {
    }

    public function load(AffiliatePartner $partner): PartnerCredentials
    {
        $settings = $partner->getSettings();
        $secrets = [];

        $blob = $partner->getSecrets();
        if ($blob !== null && $blob !== '') {
            $decoded = json_decode($this->cipher->decrypt($blob), true);
            if (is_array($decoded)) {
                foreach ($decoded as $key => $value) {
                    if (is_string($value)) {
                        $secrets[(string) $key] = $value;
                    }
                }
            }
        }

        return new PartnerCredentials($settings, $secrets);
    }

    /**
     * Validates and stores submitted configuration values. Values for
     * unknown fields are rejected, secret fields are encrypted at rest.
     *
     * @param array<string, string> $submitted
     *
     * @return list<string> validation errors (without echoing values)
     */
    public function store(AffiliatePartner $partner, array $submitted): array
    {
        $entry = $partner->getCatalogKey() !== null ? $this->catalog->find($partner->getCatalogKey()) : null;
        $errors = [];

        $settings = [];
        $secrets = $this->currentSecrets($partner);

        foreach ($submitted as $key => $value) {
            $value = trim($value);

            $field = $entry?->credentialField($key);

            if ($field === null) {
                $errors[] = sprintf('Unbekanntes Konfigurationsfeld "%s".', $key);
                continue;
            }

            if ($value === '') {
                if ($field->required && !($field->secret && array_key_exists($key, $secrets))) {
                    $errors[] = sprintf('Feld "%s" ist erforderlich.', $field->label);
                }
                continue;
            }

            if (mb_strlen($value) > 500) {
                $errors[] = sprintf('Feld "%s" ist zu lang.', $field->label);
                continue;
            }

            if ($field->secret) {
                $secrets[$key] = $value;
            } else {
                $settings[$key] = $value;
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        foreach ($entry !== null ? $entry->credentialFields : [] as $field) {
            $present = $field->secret
                ? array_key_exists($field->key, $secrets)
                : array_key_exists($field->key, $settings);

            if ($field->required && !$present) {
                $errors[] = sprintf('Feld "%s" ist erforderlich.', $field->label);
            }
        }

        if ($errors !== []) {
            return $errors;
        }

        $partner->setSettings($settings);

        if ($secrets === []) {
            $partner->setSecrets(null);
        } else {
            $partner->setSecrets($this->cipher->encrypt((string) json_encode($secrets, JSON_THROW_ON_ERROR)));
        }

        $partner->setCredentialsConfigured(true);

        return [];
    }

    /**
     * Masked display value for a secret: never reveals the stored value.
     */
    public function maskSecret(AffiliatePartner $partner, string $key): ?string
    {
        $credentials = $this->load($partner);
        $value = $credentials->secret($key);

        if ($value === null) {
            return null;
        }

        return str_repeat('*', max(0, min(12, mb_strlen($value) - 2))).' •••••• (gespeichert, verschluesselt)';
    }

    public function isConfigured(AffiliatePartner $partner): bool
    {
        $entry = $partner->getCatalogKey() !== null ? $this->catalog->find($partner->getCatalogKey()) : null;

        if ($entry === null) {
            return $partner->isCredentialsConfigured();
        }

        foreach ($entry->credentialFields as $field) {
            if (!$field->required) {
                continue;
            }

            $value = $field->secret
                ? $this->load($partner)->secret($field->key)
                : $partner->getSettings()[$field->key] ?? null;

            if (!is_string($value) || $value === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function currentSecrets(AffiliatePartner $partner): array
    {
        $blob = $partner->getSecrets();

        if ($blob === null || $blob === '') {
            return [];
        }

        $decoded = json_decode($this->cipher->decrypt($blob), true);
        $secrets = [];

        if (is_array($decoded)) {
            foreach ($decoded as $key => $value) {
                if (is_string($value)) {
                    $secrets[(string) $key] = $value;
                }
            }
        }

        return $secrets;
    }
}
