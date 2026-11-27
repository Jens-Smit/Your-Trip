<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class TripActivityInput
{
    public const int MAX_DAY_INDEX = 60;
    public const int MAX_START_MINUTES = 1439;
    public const int MAX_END_MINUTES = 1440;
    public const int MIN_DURATION_MINUTES = 15;
    public const int MAX_DURATION_MINUTES = 720;

    public function __construct(
        #[Assert\NotBlank(message: 'Bitte einen Titel angeben.')]
        #[Assert\Length(max: 150, maxMessage: 'Der Titel darf hoechstens {{ limit }} Zeichen lang sein.')]
        public readonly string $title = '',
        #[Assert\Range(min: 1, max: self::MAX_DAY_INDEX, notInRangeMessage: 'Bitte einen Tag zwischen {{ min }} und {{ max }} angeben.')]
        public readonly int $dayIndex = 0,
        #[Assert\Range(min: 0, max: self::MAX_START_MINUTES, notInRangeMessage: 'Die Startzeit muss zwischen {{ min }} und {{ max }} Minuten liegen.')]
        public readonly int $startMinutes = -1,
        #[Assert\Range(min: self::MIN_DURATION_MINUTES, max: self::MAX_DURATION_MINUTES, notInRangeMessage: 'Die Dauer muss zwischen {{ min }} und {{ max }} Minuten liegen.')]
        public readonly int $durationMinutes = 0,
    ) {
    }

    public function fitsWithinDay(): bool
    {
        return $this->startMinutes + $this->durationMinutes <= self::MAX_END_MINUTES;
    }
}
