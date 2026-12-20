<?php

declare(strict_types=1);

namespace App\Wiki\Dto;

/**
 * Facts of a Wikidata entity (Stufe 2). Every field is optional and only set
 * when Wikidata delivered it; nothing is invented. Wikidata is CC0, so no
 * attribution is required for these facts.
 */
final readonly class WikidataFacts
{
    public function __construct(
        public string $qid,
        public ?string $label,
        public ?string $description,
        public ?string $website = null,
        public ?string $imageFileTitle = null,
        public ?string $commonsCategory = null,
        public ?string $dewikiTitle = null,
        public ?float $latitude = null,
        public ?float $longitude = null,
    ) {
    }
}
