<?php

declare(strict_types=1);

namespace App\Affiliate\Catalog;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Catalog of affiliate partner candidates from the app.affiliate.catalog
 * parameter (config/packages/affiliate.yaml).
 */
final class PartnerCatalog
{
    /** @var array<string, PartnerCatalogEntry> */
    private array $entries = [];

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        #[Autowire(param: 'app.affiliate.catalog')]
        array $config,
    ) {
        foreach ($config as $key => $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $catalogKey = is_string($key) ? $key : '';
            $fields = [];
            $rawFields = $entry['credentials'] ?? [];
            if (is_array($rawFields)) {
                foreach ($rawFields as $fieldKey => $field) {
                    if (!is_string($fieldKey) || !is_array($field)) {
                        continue;
                    }

                    $label = $field['label'] ?? $fieldKey;
                    $help = $field['help'] ?? '';
                    $secret = $field['secret'] ?? false;
                    $required = $field['required'] ?? false;

                    $fields[$fieldKey] = new CredentialField(
                        $fieldKey,
                        is_string($label) ? $label : $fieldKey,
                        is_bool($secret) && $secret,
                        is_bool($required) && $required,
                        is_string($help) ? $help : '',
                    );
                }
            }

            $stringList = static function (mixed $value): array {
                if (!is_array($value)) {
                    return [];
                }

                $result = [];
                foreach ($value as $item) {
                    if (is_string($item)) {
                        $result[] = $item;
                    }
                }

                return $result;
            };

            $registrationUrl = $entry['registration_url'] ?? null;
            $docsUrl = $entry['docs_url'] ?? null;
            $label = $entry['label'] ?? null;
            $network = $entry['network'] ?? null;
            $notes = $entry['notes'] ?? null;

            $this->entries[$catalogKey] = new PartnerCatalogEntry(
                $catalogKey,
                is_string($label) ? $label : $catalogKey,
                is_string($network) ? $network : 'direct',
                is_string($registrationUrl) ? $registrationUrl : null,
                is_string($docsUrl) ? $docsUrl : null,
                $stringList($entry['checklist'] ?? null),
                $fields,
                $stringList($entry['link_modes'] ?? null) ?: ['manual'],
                is_string($notes) ? $notes : '',
            );
        }
    }

    /**
     * @return list<PartnerCatalogEntry>
     */
    public function all(): array
    {
        return array_values($this->entries);
    }

    public function find(string $key): ?PartnerCatalogEntry
    {
        return $this->entries[$key] ?? null;
    }
}
