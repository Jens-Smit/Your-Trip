<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Wiki\Contract\WikipediaGatewayInterface;

/**
 * Deterministic test double for the Wikipedia extract gateway. Static
 * storage because the functional test kernel reboots between requests.
 */
final class FakeWikipediaGateway implements WikipediaGatewayInterface
{
    /** @var array<string, string> article title -> extract */
    public static array $extracts = [];

    public static function reset(): void
    {
        self::$extracts = [];
    }

    public function findExtract(string $articleTitle): ?string
    {
        return self::$extracts[$articleTitle] ?? null;
    }
}
