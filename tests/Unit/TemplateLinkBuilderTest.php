<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Affiliate\PartnerCredentials;
use App\Affiliate\TemplateLinkBuilder;
use App\Exception\AffiliateApiException;
use PHPUnit\Framework\TestCase;

final class TemplateLinkBuilderTest extends TestCase
{
    public function testAppendsParamsAndPreservesExistingQueryAndFragment(): void
    {
        $builder = new TemplateLinkBuilder(['marker' => '339296', 'utm_source' => 'yourtrip']);

        $link = $builder->build(
            new PartnerCredentials(),
            'https://brand.example/hotel/123?room=deluxe#reviews',
            'yourtrip_offer_1',
        );

        $parts = parse_url($link->affiliateUrl);
        self::assertIsArray($parts);
        parse_str((string) ($parts['query'] ?? ''), $query);

        self::assertSame('/hotel/123', $parts['path'] ?? null);
        self::assertSame('#reviews', isset($parts['fragment']) ? '#'.$parts['fragment'] : null);
        self::assertSame('deluxe', $query['room']);
        self::assertSame('339296', $query['marker']);
        self::assertSame('yourtrip', $query['utm_source']);
        self::assertSame('yourtrip_offer_1', $query['sub_id']);
        self::assertSame('template', $link->linkType);
    }

    public function testDoesNotDuplicateTrackingParameters(): void
    {
        $builder = new TemplateLinkBuilder(['marker' => '339296']);

        $link = $builder->build(
            new PartnerCredentials(),
            'https://brand.example/hotel/123?marker=999999&keep=1',
            null,
        );

        parse_str((string) (parse_url($link->affiliateUrl)['query'] ?? ''), $query);

        self::assertSame('339296', $query['marker']);
        self::assertCount(2, $query);
        self::assertSame('1', $query['keep']);
    }

    public function testIsDeterministicAndIdempotent(): void
    {
        $builder = new TemplateLinkBuilder(['marker' => '339296']);
        $credentials = new PartnerCredentials();

        $first = $builder->build($credentials, 'https://brand.example/hotel/123', 'sub');
        $second = $builder->build($credentials, 'https://brand.example/hotel/123', 'sub');

        self::assertSame($first->affiliateUrl, $second->affiliateUrl);
    }

    public function testFailsWithoutParams(): void
    {
        $builder = new TemplateLinkBuilder();

        $this->expectException(AffiliateApiException::class);

        $builder->build(new PartnerCredentials(), 'https://brand.example/hotel/123', null);
    }

    public function testReadsParamsFromPartnerSettings(): void
    {
        $builder = new TemplateLinkBuilder();
        $credentials = new PartnerCredentials(['param_marker' => '339296', 'param_utm_source' => 'yourtrip']);

        $link = $builder->build($credentials, 'https://brand.example/', null);

        parse_str((string) (parse_url($link->affiliateUrl)['query'] ?? ''), $query);

        self::assertSame('339296', $query['marker']);
        self::assertSame('yourtrip', $query['utm_source']);
    }
}
