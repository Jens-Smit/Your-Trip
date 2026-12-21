<?php

declare(strict_types=1);

namespace App\Tourism;

final class OsmCategoryCatalog
{
    /** @var array<string, string> */
    public const array POI_TAGS = [
        'attraction' => 'sight',
        'artwork' => 'sight',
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
        'historic' => [
            'castle' => 'castle',
            'monument' => 'monument',
            'memorial' => 'monument',
            'ruins' => 'sight',
            'archaeological_site' => 'sight',
            'fort' => 'castle',
        ],
    ];

    /** @var array<string, string> */
    public const array ACCOMMODATION_TAGS = [
        'hotel' => 'hotel',
        'hostel' => 'hostel',
        'guest_house' => 'guest_house',
        'apartment' => 'apartment',
        'motel' => 'motel',
        'camp_site' => 'camping',
        'alpine_hut' => 'guest_house',
        'chalet' => 'guest_house',
    ];

    /**
     * OSM leisure=* values mapped to internal activity categories.
     *
     * @var array<string, string>
     */
    public const array ACTIVITY_TAGS = [
        'theme_park' => ActivityCategories::THEME_PARK,
        'water_park' => ActivityCategories::THEME_PARK,
        'amusement_arcade' => ActivityCategories::OTHER,
        'sports_centre' => ActivityCategories::SPORTS,
        'sports_hall' => ActivityCategories::SPORTS,
        'stadium' => ActivityCategories::SPORTS,
        'pitch' => ActivityCategories::SPORTS,
        'track' => ActivityCategories::SPORTS,
        'golf_course' => ActivityCategories::SPORTS,
        'miniature_golf' => ActivityCategories::SPORTS,
        'skate_park' => ActivityCategories::SPORTS,
        'climbing' => ActivityCategories::SPORTS,
        'ice_rink' => ActivityCategories::SPORTS,
        'fitness_centre' => ActivityCategories::SPORTS,
        'fitness_station' => ActivityCategories::SPORTS,
        'bowling_alley' => ActivityCategories::OTHER,
        'riding' => ActivityCategories::SPORTS,
        'horse_riding' => ActivityCategories::SPORTS,
        'marina' => ActivityCategories::WATER_SPORTS,
        'swimming_pool' => ActivityCategories::WATER_SPORTS,
        'swimming_area' => ActivityCategories::WATER_SPORTS,
        'beach_resort' => ActivityCategories::WATER_SPORTS,
        'slipway' => ActivityCategories::WATER_SPORTS,
        'fishing' => ActivityCategories::WATER_SPORTS,
        'park' => ActivityCategories::OTHER,
        'nature_reserve' => ActivityCategories::HIKING,
        'playground' => ActivityCategories::OTHER,
        'dog_park' => ActivityCategories::OTHER,
        'sauna' => ActivityCategories::OTHER,
        // M4: weitere dokumentierte OSM-leisure-Werte mit touristischem Bezug
        'escape_game' => ActivityCategories::OTHER,
        'trampoline_park' => ActivityCategories::SPORTS,
        'dance' => ActivityCategories::OTHER,
        'disc_golf_course' => ActivityCategories::SPORTS,
        'toboggan' => ActivityCategories::SPORTS,
    ];

    /**
     * Additional OSM key dimensions for activities (e.g. sport=*), mapped
     * the same way as POI_EXTRA_TAGS: outer key is the OSM tag key, inner
     * map maps OSM values to internal activity categories.
     *
     * @var array<string, array<string, string>>
     */
    public const array ACTIVITY_EXTRA_TAGS = [
        'sport' => [
            'swimming' => ActivityCategories::WATER_SPORTS,
            'surfing' => ActivityCategories::WATER_SPORTS,
            'diving' => ActivityCategories::WATER_SPORTS,
            'sailing' => ActivityCategories::WATER_SPORTS,
            'rowing' => ActivityCategories::WATER_SPORTS,
            'canoe' => ActivityCategories::WATER_SPORTS,
            'kayaking' => ActivityCategories::WATER_SPORTS,
            'fishing' => ActivityCategories::WATER_SPORTS,
            'beachvolleyball' => ActivityCategories::WATER_SPORTS,
            'water_ski' => ActivityCategories::WATER_SPORTS,
            'skiing' => ActivityCategories::SPORTS,
            'snowboarding' => ActivityCategories::SPORTS,
            'climbing' => ActivityCategories::SPORTS,
            'bouldering' => ActivityCategories::SPORTS,
            'hiking' => ActivityCategories::HIKING,
            'cycling' => ActivityCategories::SPORTS,
            'mountain_biking' => ActivityCategories::SPORTS,
            'golf' => ActivityCategories::SPORTS,
            'tennis' => ActivityCategories::SPORTS,
            'table_tennis' => ActivityCategories::SPORTS,
            'badminton' => ActivityCategories::SPORTS,
            'soccer' => ActivityCategories::SPORTS,
            'basketball' => ActivityCategories::SPORTS,
            'volleyball' => ActivityCategories::SPORTS,
            'handball' => ActivityCategories::SPORTS,
            'baseball' => ActivityCategories::SPORTS,
            'rugby' => ActivityCategories::SPORTS,
            'cricket' => ActivityCategories::SPORTS,
            'hockey' => ActivityCategories::SPORTS,
            'ice_hockey' => ActivityCategories::SPORTS,
            'equestrian' => ActivityCategories::SPORTS,
            'athletics' => ActivityCategories::SPORTS,
            'gymnastics' => ActivityCategories::SPORTS,
            'fitness' => ActivityCategories::SPORTS,
            'skateboard' => ActivityCategories::SPORTS,
            'archery' => ActivityCategories::SPORTS,
            'shooting' => ActivityCategories::SPORTS,
            // M4: weitere dokumentierte sport=-Werte
            'squash' => ActivityCategories::SPORTS,
            'curling' => ActivityCategories::SPORTS,
            'netball' => ActivityCategories::SPORTS,
        ],
    ];
}
