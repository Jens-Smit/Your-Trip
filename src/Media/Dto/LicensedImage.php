<?php

declare(strict_types=1);

namespace App\Media\Dto;

/**
 * Image with a free license and its attribution (requirement 4). Both are
 * persisted together so every displayed image keeps its license info.
 */
final class LicensedImage
{
    public function __construct(
        public readonly string $url,
        public readonly string $attribution,
        public readonly string $license,
        public readonly ?string $title = null,
    ) {
    }
}
