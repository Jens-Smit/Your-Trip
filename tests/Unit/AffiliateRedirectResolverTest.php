<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Affiliate\AffiliateUrlGuard;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Exception\UnsafeAffiliateRedirectException;
use App\Service\Affiliate\AffiliateRedirectResolver;
use PHPUnit\Framework\TestCase;

final class AffiliateRedirectResolverTest extends TestCase
{
    public function testResolvesAllowedHttpsUrl(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);
        $offer = new AffiliateOffer($partner, 'Hotel Lisbon', 'accommodation', 'https://booking.com/hotel/123');

        self::assertSame('https://booking.com/hotel/123', $this->resolver()->resolveTargetUrl($offer));
    }

    public function testPrefersGeneratedAffiliateUrl(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);
        $partner->addVerifiedHost('tp.example');

        $offer = new AffiliateOffer($partner, 'Hotel Lisbon', 'accommodation', 'https://booking.com/hotel/123');
        $offer->setAffiliateUrl('https://tp.example/c/abc?ulp=https%3A%2F%2Fbooking.com%2Fhotel%2F123');

        self::assertSame(
            'https://tp.example/c/abc?ulp=https%3A%2F%2Fbooking.com%2Fhotel%2F123',
            $this->resolver()->resolveTargetUrl($offer),
        );
    }

    public function testRejectsAffiliateUrlOutsideVerifiedHosts(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);

        $offer = new AffiliateOffer($partner, 'Hotel Lisbon', 'accommodation', 'https://booking.com/hotel/123');
        $offer->setAffiliateUrl('https://evil.example/c/abc');

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->resolver()->resolveTargetUrl($offer);
    }

    public function testRejectsHostOutsideAllowlist(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);
        $offer = new AffiliateOffer($partner, 'Evil', 'accommodation', 'https://evil.example.com/track');

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->resolver()->resolveTargetUrl($offer);
    }

    public function testRejectsNonHttpsUrl(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);
        $offer = new AffiliateOffer($partner, 'Insecure', 'accommodation', 'http://booking.com/hotel/123');

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->resolver()->resolveTargetUrl($offer);
    }

    public function testRejectsMalformedUrl(): void
    {
        $partner = new AffiliatePartner('Partner', []);
        $offer = new AffiliateOffer($partner, 'Broken', 'other', 'not-a-url');

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->resolver()->resolveTargetUrl($offer);
    }

    public function testRejectsUrlWithControlCharacters(): void
    {
        $partner = new AffiliatePartner('Partner', ['partner.example']);
        $offer = new AffiliateOffer($partner, 'CRLF', 'other', "https://partner.example/a\r\nSet-Cookie: x=1");

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $this->resolver()->resolveTargetUrl($offer);
    }

    private function resolver(): AffiliateRedirectResolver
    {
        return new AffiliateRedirectResolver(new AffiliateUrlGuard());
    }
}
