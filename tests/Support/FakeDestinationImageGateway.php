<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Media\Contract\DestinationImageGatewayInterface;
use App\Media\Dto\LicensedImage;

/**
 * Deterministic test double for the destination image gateway. Static
 * storage because the functional test kernel reboots between requests.
 * The lookup chain can be simulated per strategy: byFileTitle (optional
 * keyed by exact file title), byGeo, byCategory and the text fallback.
 */
final class FakeDestinationImageGateway implements DestinationImageGatewayInterface
{
    public static bool $fail = false;

    public static ?LicensedImage $image = null;

    public static ?LicensedImage $imageByFileTitle = null;

    /** @var array<string, LicensedImage> file title => image */
    public static array $imagesByFileTitle = [];

    public static ?LicensedImage $imageByCoordinates = null;

    public static ?LicensedImage $imageByCategory = null;

    public static function reset(): void
    {
        self::$fail = false;
        self::$image = null;
        self::$imageByFileTitle = null;
        self::$imagesByFileTitle = [];
        self::$imageByCoordinates = null;
        self::$imageByCategory = null;
    }

    public function findImage(string $destinationName, string $country): ?LicensedImage
    {
        if (self::$fail) {
            throw new \RuntimeException('image gateway unavailable');
        }

        return self::$image;
    }

    public function findImageByFileTitle(string $fileTitle): ?LicensedImage
    {
        if (self::$fail) {
            throw new \RuntimeException('image gateway unavailable');
        }

        return self::$imagesByFileTitle[$fileTitle] ?? self::$imageByFileTitle;
    }

    public function findImageByCoordinates(float $latitude, float $longitude): ?LicensedImage
    {
        if (self::$fail) {
            throw new \RuntimeException('image gateway unavailable');
        }

        return self::$imageByCoordinates;
    }

    public function findImageByCommonsCategory(string $category): ?LicensedImage
    {
        if (self::$fail) {
            throw new \RuntimeException('image gateway unavailable');
        }

        return self::$imageByCategory;
    }
}
