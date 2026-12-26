<?php

declare(strict_types=1);

namespace App\Service\Trip;

/**
 * Die KI-Tagesanpassung ist derzeit nicht möglich (Limit, Budget,
 * Anbieter nicht erreichbar oder Antwort strukturell unbrauchbar).
 * Die Reise bleibt in jedem Fall unverändert.
 */
final class AiDayUnavailableException extends \RuntimeException
{
}
