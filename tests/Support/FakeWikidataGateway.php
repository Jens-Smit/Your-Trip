<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Wiki\Contract\WikidataGatewayInterface;
use App\Wiki\Dto\WikidataFacts;

/**
 * Deterministic test double for the Wikidata gateway. Static storage
 * because the functional test kernel reboots between requests.
 */
final class FakeWikidataGateway implements WikidataGatewayInterface
{
    /** @var array<string, WikidataFacts> keyed by Q-ID */
    public static array $facts = [];

    /** @var array<int, string> GeoNames-ID -> Q-ID */
    public static array $qidByGeonamesId = [];

    /** @var array<string, string> lowercase name -> Q-ID (Proximitaets-Fallback) */
    public static array $qidByNameNear = [];

    public static bool $fail = false;

    public static function reset(): void
    {
        self::$facts = [];
        self::$qidByGeonamesId = [];
        self::$qidByNameNear = [];
        self::$fail = false;
    }

    public static function seed(int $geonamesId, string $qid, ?string $dewikiTitle = null, ?string $commonsCategory = null, ?string $imageFileTitle = null, ?string $website = null): void
    {
        self::$qidByGeonamesId[$geonamesId] = $qid;
        self::$facts[$qid] = new WikidataFacts(
            $qid,
            $dewikiTitle ?? 'Teststadt',
            'Kreisstadt in Deutschland',
            $website,
            $imageFileTitle,
            $commonsCategory,
            $dewikiTitle,
        );
    }

    public function findQidByGeonamesId(int $geonamesId): ?string
    {
        if (self::$fail) {
            return null;
        }

        return self::$qidByGeonamesId[$geonamesId] ?? null;
    }

    public function findQidByNameNear(string $name, float $latitude, float $longitude): ?string
    {
        if (self::$fail) {
            return null;
        }

        return self::$qidByNameNear[mb_strtolower(trim($name))] ?? null;
    }

    public function findFacts(string $qid): ?WikidataFacts
    {
        if (self::$fail) {
            return null;
        }

        return self::$facts[$qid] ?? null;
    }
}
