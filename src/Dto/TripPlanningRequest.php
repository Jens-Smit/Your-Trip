<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class TripPlanningRequest
{
    public const string MOBILITY_WALK = 'walk';
    public const string MOBILITY_PUBLIC = 'public_transport';
    public const string MOBILITY_CAR = 'rental_car';
    public const string MOBILITY_BIKE = 'bike';

    /** @var list<string> */
    public const array MOBILITIES = [
        self::MOBILITY_WALK,
        self::MOBILITY_PUBLIC,
        self::MOBILITY_CAR,
        self::MOBILITY_BIKE,
    ];

    #[Assert\NotBlank(message: 'Bitte waehle ein Reiseziel.')]
    public string $destinationSlug = '';

    #[Assert\Type(\DateTimeImmutable::class)]
    public ?\DateTimeImmutable $startDate = null;

    #[Assert\Type(\DateTimeImmutable::class)]
    #[Assert\Expression(
        expression: 'value === null or this.startDate === null or this.startDate <= value',
        message: 'Das Enddatum muss nach dem Startdatum liegen.',
    )]
    public ?\DateTimeImmutable $endDate = null;

    #[Assert\Positive]
    #[Assert\LessThan(value: 20, message: 'Bitte kontaktiere uns fuer grosse Gruppen.')]
    public int $adults = 2;

    #[Assert\PositiveOrZero]
    #[Assert\LessThan(value: 20)]
    public int $children = 0;

    /** @var list<string> */
    #[Assert\Choice(choices: ['beach', 'nature', 'culture', 'food', 'adventure', 'wellness', 'family', 'history', 'nightlife', 'shopping'], multiple: true)]
    public array $interests = [];

    #[Assert\Length(max: 2000)]
    public ?string $notes = null;

    #[Assert\PositiveOrZero]
    public ?int $budgetTotalMinor = null;

    #[Assert\Choice(choices: ['EUR'])]
    public string $currency = 'EUR';

    #[Assert\Choice(choices: TripPlanningRequest::MOBILITIES)]
    public string $mobility = self::MOBILITY_PUBLIC;

    public function getTripDurationDays(): int
    {
        if ($this->startDate === null || $this->endDate === null) {
            return 1;
        }

        $diff = (int) $this->endDate->diff($this->startDate)->format('%a');

        return max(1, $diff);
    }
}
