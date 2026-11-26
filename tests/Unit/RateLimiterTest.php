<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Security\RateLimiter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class RateLimiterTest extends TestCase
{
    public function testAllowsRequestsUpToTheLimitAndBlocksAfterwards(): void
    {
        $limiter = new RateLimiter(new ArrayAdapter());

        self::assertTrue($limiter->allow('companion.127.0.0.1', 2, 3600));
        self::assertTrue($limiter->allow('companion.127.0.0.1', 2, 3600));
        self::assertFalse($limiter->allow('companion.127.0.0.1', 2, 3600));
        self::assertFalse($limiter->allow('companion.127.0.0.1', 2, 3600));
    }

    public function testBucketsAreCountedSeparately(): void
    {
        $limiter = new RateLimiter(new ArrayAdapter());

        self::assertTrue($limiter->allow('companion.127.0.0.1', 1, 3600));
        self::assertTrue($limiter->allow('companion.192.168.0.1', 1, 3600));
    }
}
