<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Geo\TextNormalizer;
use PHPUnit\Framework\TestCase;

final class TextNormalizerTest extends TestCase
{
    private TextNormalizer $normalizer;

    protected function setUp(): void
    {
        $this->normalizer = new TextNormalizer();
    }

    public function testNormalizeSearchKeyLowercases(): void
    {
        self::assertSame('lissabon', $this->normalizer->normalizeSearchKey('Lissabon'));
        self::assertSame('berlin', $this->normalizer->normalizeSearchKey('BERLIN'));
    }

    public function testNormalizeSearchKeyReplacesGermanUmlauts(): void
    {
        self::assertSame('muenchen', $this->normalizer->normalizeSearchKey('München'));
        self::assertSame('muenchen', $this->normalizer->normalizeSearchKey('Muenchen'));
        self::assertSame('muenchen', $this->normalizer->normalizeSearchKey('muenchen'));
    }

    public function testNormalizeSearchKeyHandlesAllUmlautVariants(): void
    {
        self::assertSame('kaele', $this->normalizer->normalizeSearchKey('Käle'));
        self::assertSame('oel', $this->normalizer->normalizeSearchKey('Öl'));
        self::assertSame('ueber', $this->normalizer->normalizeSearchKey('Über'));
        self::assertSame('strasse', $this->normalizer->normalizeSearchKey('Straße'));
        self::assertSame('gross', $this->normalizer->normalizeSearchKey('groß'));
    }

    public function testNormalizeSearchKeyHandlesOtherAccents(): void
    {
        self::assertSame('cafe', $this->normalizer->normalizeSearchKey('Café'));
        self::assertSame('sao', $this->normalizer->normalizeSearchKey('São'));
        self::assertSame('francois', $this->normalizer->normalizeSearchKey('François'));
    }

    public function testNormalizeSearchKeyTrimsWhitespace(): void
    {
        self::assertSame('berlin', $this->normalizer->normalizeSearchKey('  Berlin  '));
    }

    public function testCountryDisplayNameConvertsIsoToName(): void
    {
        self::assertSame('Deutschland', $this->normalizer->countryDisplayName('DE'));
        self::assertSame('Deutschland', $this->normalizer->countryDisplayName('de'));
        self::assertSame('Österreich', $this->normalizer->countryDisplayName('AT'));
        self::assertSame('Schweiz', $this->normalizer->countryDisplayName('CH'));
        self::assertSame('Frankreich', $this->normalizer->countryDisplayName('FR'));
        self::assertSame('Tschechien', $this->normalizer->countryDisplayName('CZ'));
    }

    public function testCountryDisplayNameKeepsFullName(): void
    {
        self::assertSame('Deutschland', $this->normalizer->countryDisplayName('Deutschland'));
        self::assertSame('Portugal', $this->normalizer->countryDisplayName('Portugal'));
    }

    public function testCountryDisplayNameReturnsUnknownUnchanged(): void
    {
        self::assertSame('Atlantis', $this->normalizer->countryDisplayName('Atlantis'));
        self::assertSame('XX', $this->normalizer->countryDisplayName('XX'));
    }

    public function testCountryDisplayNameHandlesEmptyString(): void
    {
        self::assertSame('', $this->normalizer->countryDisplayName(''));
        self::assertSame('', $this->normalizer->countryDisplayName('   '));
    }

    public function testCountryIsoCodeFromIso(): void
    {
        self::assertSame('DE', $this->normalizer->countryIsoCode('DE'));
        self::assertSame('DE', $this->normalizer->countryIsoCode('de'));
        self::assertSame('AT', $this->normalizer->countryIsoCode('AT'));
    }

    public function testCountryIsoCodeFromName(): void
    {
        self::assertSame('DE', $this->normalizer->countryIsoCode('Deutschland'));
        self::assertSame('AT', $this->normalizer->countryIsoCode('Österreich'));
        self::assertSame('AT', $this->normalizer->countryIsoCode('Oesterreich'));
        self::assertSame('CH', $this->normalizer->countryIsoCode('Schweiz'));
    }

    public function testCountryIsoCodeReturnsNullForUnknown(): void
    {
        self::assertNull($this->normalizer->countryIsoCode('Atlantis'));
        self::assertNull($this->normalizer->countryIsoCode(''));
    }
}
