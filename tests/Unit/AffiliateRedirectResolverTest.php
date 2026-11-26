<?php

declare(strict_types=1);

namespace App\Tests\Unit;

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

        $resolver = new AffiliateRedirectResolver();

        self::assertSame('https://booking.com/hotel/123', $resolver->resolveTargetUrl($offer));
    }

    public function testRejectsHostOutsideAllowlist(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);
        $offer = new AffiliateOffer($partner, 'Evil', 'accommodation', 'https://evil.example.com/track');

        $resolver = new AffiliateRedirectResolver();

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $resolver->resolveTargetUrl($offer);
    }

    public function testRejectsNonHttpsUrl(): void
    {
        $partner = new AffiliatePartner('Booking', ['booking.com']);
        $offer = new AffiliateOffer($partner, 'Insecure', 'accommodation', 'http://booking.com/hotel/123');

        $resolver = new AffiliateRedirectResolver();

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $resolver->resolveTargetUrl($offer);
    }

    public function testRejectsMalformedUrl(): void
    {
        $partner = new AffiliatePartner('Partner', []);
        $offer = new AffiliateOffer($partner, 'Broken', 'other', 'not-a-url');

        $resolver = new AffiliateRedirectResolver();

        $this->expectException(UnsafeAffiliateRedirectException::class);

        $resolver->resolveTargetUrl($offer);
    }
}
