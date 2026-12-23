<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Tourism\TeaserFormatter;
use PHPUnit\Framework\TestCase;

final class TeaserFormatterTest extends TestCase
{
    private TeaserFormatter $formatter;

    protected function setUp(): void
    {
        $this->formatter = new TeaserFormatter();
    }

    public function testTeaserStripsIpaDialectsAndAdministrativeSentence(): void
    {
        $extract = 'Leipzig [ˈlaɪptsɪç] (im sächsischen Dialekt Leibzsch, obersorbisch Lipsk) ist eine kreisfreie Stadt. '
            . 'Die Stadt ist ein kulturelles Zentrum mit Museen, Musik und lebendiger Kneipenszene. '
            . 'Weitere Details folgen.';

        $teaser = $this->formatter->teaser($extract);

        self::assertStringNotContainsString('laɪptsɪç', $teaser);
        self::assertStringNotContainsString('Leibzsch', $teaser);
        self::assertStringNotContainsString('kreisfreie', $teaser);
        self::assertStringContainsString('kulturelles Zentrum', $teaser);
    }

    public function testTeaserKeepsGoodFirstSentence(): void
    {
        $teaser = $this->formatter->teaser('Kiel ist die Landeshauptstadt von Schleswig-Holstein.');

        self::assertSame('Kiel ist die Landeshauptstadt von Schleswig-Holstein.', $teaser);
    }

    public function testTeaserLimitsToTwoSentences(): void
    {
        $teaser = $this->formatter->teaser('Rom ist die Hauptstadt Italiens. Die Stadt lockt mit Antike und dolce vita. Ein dritter Satz folgt.');

        self::assertSame('Rom ist die Hauptstadt Italiens. Die Stadt lockt mit Antike und dolce vita.', $teaser);
    }

    public function testTeaserTruncatesLongTextAtWordBoundary(): void
    {
        $teaser = $this->formatter->teaser(str_repeat('Wort ', 200), 40);

        self::assertLessThanOrEqual(40, mb_strlen($teaser));
        self::assertStringEndsNotWith(' ', $teaser);
    }

    public function testTeaserReturnsEmptyStringForPurelyAdministrativeText(): void
    {
        self::assertSame('', $this->formatter->teaser('Leipzig ist eine kreisfreie Stadt.'));
    }

    public function testCleanRemovesNestedParentheses(): void
    {
        $cleaned = $this->formatter->clean('Berlin (Hauptstadt (Deutschland)) ist eine Metropole.');

        self::assertSame('Berlin ist eine Metropole.', $cleaned);
    }

    public function testTaglineIsShorterThanTeaserMax(): void
    {
        $tagline = $this->formatter->tagline(
            'Lissabon ist die Hauptstadt Portugals. Die Stadt am Tejo begeistert mit Aussichtspunkten, Fado und Pastéis de nata. Danach folgt noch sehr viel weiterer Text über die Geschichte der Stadt.',
        );

        self::assertLessThanOrEqual(TeaserFormatter::TAGLINE_MAX_LENGTH, mb_strlen($tagline));
        self::assertStringContainsString('Hauptstadt', $tagline);
    }

    public function testTeaserWithEmptyInputReturnsEmptyString(): void
    {
        self::assertSame('', $this->formatter->teaser('  '));
    }
}
