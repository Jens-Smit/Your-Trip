<?php

declare(strict_types=1);

namespace App\Wiki\Contract;

/**
 * Port for Wikipedia lead paragraphs (Stufe 3: Beschreibungstexte). Texts
 * are CC BY-SA 4.0; callers must record the provenance per entity.
 */
interface WikipediaGatewayInterface
{
    /**
     * Returns the plain-text lead paragraph of the given German Wikipedia
     * article, or null when it does not exist.
     */
    public function findExtract(string $articleTitle): ?string;
}
