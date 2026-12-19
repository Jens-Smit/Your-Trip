<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Routing\Contract\RoutingGatewayInterface;
use App\Routing\Dto\RouteResult;

/**
 * Deterministic in-memory replacement for the routing gateway (RI-7).
 */
final class FakeRoutingGateway implements RoutingGatewayInterface
{
    /** @var array<string, RouteResult> */
    public static array $routes = [];

    public static function reset(): void
    {
        self::$routes = [];
    }

    public function findRoute(string $profile, float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): ?RouteResult
    {
        $key = sprintf(
            '%s|%s,%s|%s,%s',
            $profile,
            number_format($fromLatitude, 4, '.', ''),
            number_format($fromLongitude, 4, '.', ''),
            number_format($toLatitude, 4, '.', ''),
            number_format($toLongitude, 4, '.', ''),
        );

        return self::$routes[$key] ?? null;
    }
}
