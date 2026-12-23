<?php

declare(strict_types=1);

namespace App\Tourism;

/**
 * Bereinigt automatisch bezogene Beschreibungstexte (z. B. Wikipedia-Extrakte)
 * zu kurzen, lesbaren Teasern: Lautschrift, Klammern mit Dialekt- und
 * Sprachhinweisen sowie verwaltungstechnische Floskeln ("kreisfreie Stadt")
 * werden entfernt. Es wird nichts erfunden – nur mechanisch gekürzt.
 */
final class TeaserFormatter
{
    public const int TAGLINE_MAX_LENGTH = 140;
    private const int TEASER_MAX_SENTENCES = 2;

    /** Ab wann ein Like-Zähler öffentlich angezeigt wird (darunter nur Icon). */
    public const int PUBLIC_LIKE_THRESHOLD = 5;

    /**
     * Kurzer Teaser: bereinigt und auf 1–2 Sätze gekürzt. Sätze mit
     * reinen Verwaltungs-Definitionen werden übersprungen, wenn bessere
     * Sätze folgen; gefolgt von einem harten Abschnitt an der Wortgrenze.
     */
    public function teaser(string $text, int $maxLength = 220): string
    {
        $sentences = $this->extractSentences($text);

        if ($sentences === []) {
            return '';
        }

        $interesting = array_values(array_filter(
            $sentences,
            static fn (string $sentence): bool => !self::isBoring($sentence),
        ));

        if ($interesting === []) {
            return '';
        }

        $picked = \array_slice($interesting, 0, self::TEASER_MAX_SENTENCES);
        $teaser = implode(' ', $picked);

        if (mb_strlen($teaser) > $maxLength) {
            $teaser = $this->truncateAtWordBoundary($teaser, $maxLength);
        }

        return trim($teaser);
    }

    /**
     * Tagline-Variante: noch kompakter (max. 140 Zeichen, 1–2 Sätze).
     */
    public function tagline(string $text): string
    {
        return $this->teaser($text, self::TAGLINE_MAX_LENGTH);
    }

    /**
     * Bereinigt den kompletten Text, ohne ihn inhaltlich zu kürzen:
     * Lautschrift in eckigen Klammern, IPA in Schrägstrichen und
     * eingeklammerte Einschübe (Dialekte, Sprachen, Klammerzusätze) raus.
     */
    public function clean(string $text): string
    {
        $cleaned = trim($text);

        for ($pass = 0; $pass < 3; ++$pass) {
            $previous = $cleaned;
            $cleaned = preg_replace('/\[[^\]\[]{0,80}\]/u', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\/[^\/\s][^\/]{0,60}\/(?=\s)/u', '', $cleaned) ?? $cleaned;
            $cleaned = preg_replace('/\([^()]{0,160}\)/u', '', $cleaned) ?? $cleaned;

            if ($cleaned === $previous) {
                break;
            }
        }

        $cleaned = preg_replace('/\s{2,}/u', ' ', $cleaned) ?? $cleaned;
        $cleaned = str_replace([' ,', ' .', ' ;'], [',', '.', ';'], $cleaned);

        return trim($cleaned);
    }

    /**
     * Sätze mit rein definitorischen Verwaltungsformulierungen sind für
     * einen Reisetext ungeeignet und werden bei Alternativen übersprungen.
     */
    private static function isBoring(string $sentence): bool
    {
        $boringPatterns = [
            '/kreisfreie[rn]? Stadt/i',
            '/\b(Gemeinde|Landkreis|Stadtbezirk|Regierungsbezirk|Verbandsgemeinde|Verwaltungsgemeinschaft)\b/i',
            '/ist eine (Stadt|Kleinstadt|Ortschaft)\b/i',
        ];

        foreach ($boringPatterns as $pattern) {
            if (preg_match($pattern, $sentence) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function extractSentences(string $text): array
    {
        $cleaned = $this->clean($text);

        if ($cleaned === '') {
            return [];
        }

        $parts = preg_split('/(?<=[.!?])\s+/u', $cleaned, -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_filter(
            array_map(static fn (string $part): string => trim($part), $parts),
            static fn (string $part): bool => $part !== '',
        ));
    }

    private function truncateAtWordBoundary(string $text, int $maxLength): string
    {
        if (mb_strlen($text) <= $maxLength) {
            return $text;
        }

        $truncated = mb_substr($text, 0, $maxLength);
        $lastSpace = mb_strrpos($truncated, ' ');

        if ($lastSpace === false) {
            return rtrim($truncated, '.,;:–-');
        }

        return trim(mb_substr($truncated, 0, $lastSpace));
    }
}
