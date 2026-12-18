<?php

declare(strict_types=1);

namespace App\Service\Planning;

/**
 * Requirement: trip planning must always be powered by AI. When the AI
 * provider is unavailable, rate-limited or over budget, generation fails
 * explicitly instead of silently degrading to a deterministic template.
 */
final class TripGenerationUnavailableException extends \RuntimeException
{
}
