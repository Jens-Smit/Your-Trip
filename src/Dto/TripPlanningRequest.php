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

    /** Deutsche Anzeigename der Verkehrsmittel (auch für Karten-Hinweise). */
    private const array MOBILITY_LABELS = [
        self::MOBILITY_WALK => 'Zu Fuß',
        self::MOBILITY_PUBLIC => 'Öffentliche Verkehrsmittel (Wege als Fußwege)',
        self::MOBILITY_CAR => 'PKW',
        self::MOBILITY_BIKE => 'Fahrrad',
    ];

    public static function mobilityLabel(?string $mobility): ?string
    {
        if ($mobility === null) {
            return null;
        }

        return self::MOBILITY_LABELS[$mobility] ?? null;
    }

    public ?string $destinationSlug = null;

    #[Assert\NotBlank(message: 'Bitte gib ein Reiseziel ein (z. B. Stadt oder Ort).')]
    #[Assert\Length(max: 120)]
    public ?string $destinationQuery = null;

    #[Assert\Type(\DateTimeImmutable::class)]
    public ?\DateTimeImmutable $startDate = null;

    #[Assert\Type(\DateTimeImmutable::class)]
    #[Assert\Expression(
        expression: 'value === null or this.startDate === null or this.startDate <= value',
        message: 'Das Enddatum muss nach dem Startdatum liegen.',
    )]
    public ?\DateTimeImmutable $endDate = null;

    #[Assert\Positive]
    #[Assert\LessThan(value: 20, message: 'Bitte kontaktiere uns für grosse Gruppen.')]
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

    /** Budget display in whole Euro (requirement 7); maps to the minor-unit field. */
    public function getBudgetEur(): ?float
    {
        if ($this->budgetTotalMinor === null) {
            return null;
        }

        return round($this->budgetTotalMinor / 100, 2);
    }

    public function setBudgetEur(?float $budgetEur): void
    {
        $this->budgetTotalMinor = $budgetEur === null ? null : (int) round($budgetEur * 100);
    }

    #[Assert\Choice(choices: ['EUR'])]
    public string $currency = 'EUR';

    #[Assert\Choice(choices: TripPlanningRequest::MOBILITIES)]
    public string $mobility = self::MOBILITY_PUBLIC;

    #[Assert\Callback]
    public function validateDestination(\Symfony\Component\Validator\Context\ExecutionContextInterface $context): void
    {
        if (trim($this->destinationQuery ?? '') === '') {
            $context->buildViolation('Bitte gib ein Reiseziel ein (z. B. Stadt oder Ort).')
                ->atPath('destinationQuery')
                ->addViolation();
        }
    }

    public function getTripDurationDays(): int
    {
        if ($this->startDate === null || $this->endDate === null) {
            return 1;
        }

        $diff = (int) $this->endDate->diff($this->startDate)->format('%a');

        return $diff + 1;
    }
}
