<?php

declare(strict_types=1);

namespace App\Twig;

use App\Tourism\TeaserFormatter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Formatiert automatisch bezogene Beschreibungstexte (z. B. Wikipedia-Extrakte)
 * zu kurzen, sauberen Teasern in der Darstellung – ohne Lautschrift,
 * Dialekt-Klammern oder Verwaltungsfloskeln.
 */
final class TeaserExtension extends AbstractExtension
{
    public function __construct(
        private readonly TeaserFormatter $teaserFormatter,
    ) {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('teaser', [$this, 'teaser']),
            new TwigFilter('teaser_tagline', [$this, 'teaserTagline']),
        ];
    }

    public function teaser(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        return $this->teaserFormatter->teaser($text);
    }

    public function teaserTagline(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        return $this->teaserFormatter->tagline($text);
    }
}
