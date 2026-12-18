<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Media\Contract\DestinationImageGatewayInterface;
use App\Media\Dto\LicensedImage;

/**
 * Deterministic test double for the destination image gateway. Static
 * storage because the functional test kernel reboots between requests.
 */
final class FakeDestinationImageGateway implements DestinationImageGatewayInterface
{
    public static bool $fail = false;

    public static ?LicensedImage $image = null;

    public static function reset(): void
    {
        self::$fail = false;
        self::$image = null;
    }

    public function findImage(string $destinationName, string $country): ?LicensedImage
    {
        if (self::$fail) {
            throw new \RuntimeException('image gateway unavailable');
        }

        if (self::$image !== null) {
            return self::$image;
        }

        return new LicensedImage(
            'https://commons.test/images/'.$destinationName.'.jpg',
            'Bild: Testautor, Lizenz: CC BY-SA 4.0 (via Wikimedia Commons)',
            'CC BY-SA 4.0',
        );
    }
}
