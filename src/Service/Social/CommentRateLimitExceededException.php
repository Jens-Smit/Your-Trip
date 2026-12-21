<?php

declare(strict_types=1);

namespace App\Service\Social;

final class CommentRateLimitExceededException extends \RuntimeException
{
    public function __construct()
    {
        parent::__construct('Das Tageslimit für Kommentare ist erreicht.');
    }
}
