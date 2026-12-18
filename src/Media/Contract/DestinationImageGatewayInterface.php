<?php

declare(strict_types=1);

namespace App\Media\Contract;

use App\Media\Dto\LicensedImage;

/**
 * Port for freely licensed images of a destination. Implementations wrap
 * open media APIs and must return the license and attribution together
 * with the image URL.
 */
interface DestinationImageGatewayInterface
{
    public function findImage(string $destinationName, string $country): ?LicensedImage;
}
