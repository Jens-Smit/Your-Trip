<?php

declare(strict_types=1);

namespace App\Security;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Simple fixed-window rate limiter backed by the application cache pool.
 */
final class RateLimiter
{
    public function __construct(
        private readonly CacheItemPoolInterface $pool,
    ) {
    }

    public function allow(string $bucketName, int $limit, int $windowSeconds): bool
    {
        $item = $this->pool->getItem('rate_limit_' . hash('sha256', $bucketName));
        $current = $item->get();
        $count = is_int($current) ? $current : 0;

        if ($count >= $limit) {
            return false;
        }

        $item->set($count + 1);
        $item->expiresAfter($windowSeconds);
        $this->pool->save($item);

        return true;
    }
}
