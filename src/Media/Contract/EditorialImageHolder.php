<?php

declare(strict_types=1);

namespace App\Media\Contract;

/**
 * Editorial image maintenance for places and activities: the image is
 * stored together with its attribution and license so freely licensed
 * images can be set, viewed and deleted consistently (MCP Bildpflege).
 */
interface EditorialImageHolder
{
    public function getImageUrl(): ?string;

    public function getImageAttribution(): ?string;

    public function getImageLicense(): ?string;

    public function setImage(string $url, string $attribution, string $license): void;

    public function clearImage(): void;
}
