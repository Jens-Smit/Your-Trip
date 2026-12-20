<?php

declare(strict_types=1);

namespace App\Wiki\Contract;

use App\Wiki\Dto\WikidataFacts;

/**
 * Port for Wikidata lookups (Stufe 2: Faktenanker). GeoNames IDs map to
 * Wikidata via property P1566, OSM objects carry the wikidata tag directly,
 * so no text search is required. Wikidata is licensed CC0.
 */
interface WikidataGatewayInterface
{
    /**
     * Resolves the Wikidata Q-ID for a GeoNames ID via property P1566.
     * Returns null when no entity is linked.
     */
    public function findQidByGeonamesId(int $geonamesId): ?string;

    /**
     * Loads the German label/description, official website (P856), lead
     * image (P18), Commons category (P373) and the German Wikipedia sitelink
     * of an entity. Returns null when the entity does not exist.
     */
    public function findFacts(string $qid): ?WikidataFacts;
}
