<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Activity;
use App\Entity\Destination;
use App\Entity\Place;

final class TestDestinationFactory
{
    public static function destination(string $slug = 'lissabon'): Destination
    {
        return new Destination(
            $slug,
            'Lissabon',
            'Portugal',
            'Huegelstadt am Tejo',
            'Lissabon ist die Hauptstadt Portugals.',
            'Mai bis September',
            4,
        );
    }

    /** @return list<Place> */
    public static function places(Destination $destination): array
    {
        $place1 = new Place($destination, 'torre-de-belem', 'Torre de Belem', 'sight', 'Historischer Wehrturm.', 38.6916, -9.2160);
        $place1->setVisitDurationMinutes(60);
        $place1->setPriceLevel('low');

        $place2 = new Place($destination, 'alfama', 'Alfama', 'district', 'Altstadtviertel mit Gassen.', 38.7118, -9.1300);
        $place2->setVisitDurationMinutes(120);
        $place2->setPriceLevel('free');

        return [$place1, $place2];
    }

    /** @return list<Activity> */
    public static function activities(Destination $destination): array
    {
        return [
            new Activity($destination, 'Surfkurs Costa da Caparica', Activity::CATEGORY_WATER_SPORTS, 38.6450, -9.2350),
            new Activity($destination, 'Stadtfuehrung Alfama', Activity::CATEGORY_TOUR, 38.7118, -9.1300),
        ];
    }
}
