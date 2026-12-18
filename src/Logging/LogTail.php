<?php

declare(strict_types=1);

namespace App\Logging;

/** @internal */
final readonly class LogTail
{
    /** @param list<string> $lines */
    public function __construct(
        public string $fileName,
        public array $lines,
    ) {
    }
}
