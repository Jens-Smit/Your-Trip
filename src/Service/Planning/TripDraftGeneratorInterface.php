<?php

declare(strict_types=1);

namespace App\Service\Planning;

use App\Dto\TripDraft;
use App\Dto\TripPlanningRequest;
use App\Entity\Destination;

interface TripDraftGeneratorInterface
{
    /**
     * @param list<\App\Entity\Place>     $places
     * @param list<\App\Entity\Activity> $activities
     */
    public function generate(Destination $destination, TripPlanningRequest $request, array $places, array $activities = []): TripDraft;
}
