<?php

declare(strict_types=1);

namespace App\Tourism;

final class OsmCategoryCatalog
{
    /** @var array<string, string> */
    public const array POI_TAGS = [
        'attraction' => 'sight',
        'museum' => 'museum',
        'gallery' => 'museum',
        'theme_park' => 'theme_park',
        'zoo' => 'zoo',
        'aquarium' => 'zoo',
        'viewpoint' => 'viewpoint',
        'beach_resort' => 'beach',
    ];

    /** @var array<string, array<string, string>> */
    public const array POI_EXTRA_TAGS = [
        'natural' => ['beach' => 'beach'],
        'historic' => ['castle' => 'castle', 'monument' => 'monument'],
    ];

    /** @var array<string, string> */
    public const array ACCOMMODATION_TAGS = [
        'hotel' => 'hotel',
        'hostel' => 'hostel',
        'guest_house' => 'guest_house',
        'apartment' => 'apartment',
        'motel' => 'motel',
        'camp_site' => 'camping',
    ];

    /** @var array<string, string> */
    public const array ACTIVITY_TAGS = [
        'theme_park' => 'theme_park',
        'water_park' => 'theme_park',
        'sports_centre' => 'sports',
        'stadium' => 'sports',
        'golf_course' => 'sports',
        'marina' => 'water_sports',
        'riding' => 'sports',
    ];
}
