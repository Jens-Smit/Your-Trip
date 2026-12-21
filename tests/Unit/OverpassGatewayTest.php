<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Destination;
use App\Exception\GeoImportException;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\OverpassGateway;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class OverpassGatewayTest extends TestCase
{
    public function testFindPointsOfInterestMapsOsmElements(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            self::assertSame('POST', $method);
            self::assertSame('https://overpass.test/api/interpreter', $url);
            $body = $options['body'] ?? '';
            $bodyString = is_string($body) ? $body : '';
            parse_str($bodyString, $formFields);
            $queryData = $formFields['data'] ?? '';
            $overpassQuery = is_string($queryData) ? $queryData : '';
            self::assertStringContainsString('nwr[tourism~"^(attraction', $overpassQuery);
            self::assertStringContainsString('nwr[natural~"^(beach)$"]', $overpassQuery);

            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 123, 'lat' => 53.8656, 'lon' => 10.6846, 'tags' => ['tourism' => 'museum', 'name' => 'Holstentor']],
                    ['type' => 'way', 'id' => 456, 'center' => ['lat' => 53.86, 'lon' => 10.68], 'tags' => ['tourism' => 'attraction', 'name' => 'Altstadt']],
                    ['type' => 'node', 'id' => 789, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['tourism' => 'attraction']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);

        $pois = $gateway->findPointsOfInterest($this->destination(), 10);

        self::assertCount(2, $pois);
        self::assertSame('node/123', $pois[0]->externalId);
        self::assertSame('Holstentor', $pois[0]->name);
        self::assertSame('museum', $pois[0]->category);
        self::assertSame('way/456', $pois[1]->externalId);
    }

    public function testFindAccommodationsMapsTypes(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 1, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['tourism' => 'hotel', 'name' => 'Hotel Travemünde', 'addr:street' => 'Vorgehensstraße', 'addr:city' => 'Luebeck']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $accommodations = $gateway->findAccommodations($this->destination(), 10);

        self::assertCount(1, $accommodations);
        self::assertSame('hotel', $accommodations[0]->type);
        self::assertSame('Vorgehensstraße Luebeck', $accommodations[0]->address);
    }

    public function testFindGastronomyMapsAmenities(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            $body = $options['body'] ?? '';
            $bodyString = is_string($body) ? $body : '';
            parse_str($bodyString, $formFields);
            $queryData = $formFields['data'] ?? '';
            $overpassQuery = is_string($queryData) ? $queryData : '';
            self::assertStringContainsString('nwr[amenity~"^(restaurant|cafe|fast_food|bar|pub|ice_cream|biergarten)$"]', $overpassQuery);

            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 11, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['amenity' => 'restaurant', 'name' => 'Niederegger Café']],
                    ['type' => 'node', 'id' => 12, 'lat' => 53.87, 'lon' => 10.69, 'tags' => ['amenity' => 'unknown_value', 'name' => 'Kein Gastronomie']],
                    ['type' => 'node', 'id' => 13, 'lat' => 53.88, 'lon' => 10.7, 'tags' => ['amenity' => 'bar']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $gastronomy = $gateway->findGastronomy($this->destination(), 10);

        self::assertCount(1, $gastronomy);
        self::assertSame('node/11', $gastronomy[0]->externalId);
        self::assertSame('restaurant', $gastronomy[0]->category);
    }

    public function testFindActivitiesMapsLeisureAndSportTags(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            $body = $options['body'] ?? '';
            $bodyString = is_string($body) ? $body : '';
            parse_str($bodyString, $formFields);
            $queryData = $formFields['data'] ?? '';
            $overpassQuery = is_string($queryData) ? $queryData : '';
            self::assertStringContainsString('nwr[leisure~"^(', $overpassQuery);
            self::assertStringContainsString('nwr[sport~"^(', $overpassQuery);
            self::assertStringContainsString('swimming', $overpassQuery);
            self::assertStringContainsString('nature_reserve', $overpassQuery);

            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 1, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['leisure' => 'marina', 'name' => 'Yachthafen']],
                    ['type' => 'node', 'id' => 2, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['sport' => 'swimming', 'name' => 'Ostseebad']],
                    ['type' => 'way', 'id' => 3, 'center' => ['lat' => 53.9, 'lon' => 10.7], 'tags' => ['leisure' => 'nature_reserve', 'name' => 'Nature Reserve']],
                    ['type' => 'node', 'id' => 4, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['sport' => 'skiing', 'name' => 'Skilift']],
                    ['type' => 'node', 'id' => 5, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['leisure' => 'unknown_value', 'name' => 'Ignoriert']],
                    ['type' => 'node', 'id' => 6, 'lat' => 53.8, 'lon' => 10.6, 'tags' => ['leisure' => 'park']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);

        $activities = $gateway->findActivities($this->destination(), 10);

        self::assertCount(4, $activities);
        self::assertSame('water_sports', $activities[0]->category, 'marina ist Wassersport.');
        self::assertSame('water_sports', $activities[1]->category, 'sport=swimming ist Wassersport.');
        self::assertSame('hiking', $activities[2]->category, 'nature_reserve ist Wandern.');
        self::assertSame('sports', $activities[3]->category, 'sport=skiing ist Sport.');
    }

    public function testDestinationWithoutCoordinatesYieldsNoApiCall(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Must not be called.');
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $destination = TestDestinationFactory::destination();

        self::assertSame([], $gateway->findPointsOfInterest($destination, 10));
    }

    public function testInvalidResponseIsTranslated(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse('<html>gateway timeout</html>', ['http_code' => 504]);
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);

        $this->expectException(GeoImportException::class);
        $gateway->findActivities($this->destination(), 10);
    }

    private function destination(): Destination
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $destination->setCountryEntity(new \App\Entity\Country('DE', 'Deutschland', 2921044, 51.0, 10.0));

        return $destination;
    }
    public function testFindTransitStopsMapsOsmElements(): void
    {
        $client = new MockHttpClient(static function (string $method, string $url, array $options): MockResponse {
            $body = $options['body'] ?? '';
            $bodyString = is_string($body) ? $body : '';
            parse_str($bodyString, $formFields);
            $overpassQuery = $formFields['data'] ?? '';
            $overpassQueryString = is_string($overpassQuery) ? $overpassQuery : '';
            self::assertStringContainsString('nwr[public_transport~"^(platform)$"]', $overpassQueryString);
            self::assertStringContainsString('nwr[highway~"^(bus_stop)$"]', $overpassQueryString);
            self::assertStringContainsString('nwr[railway~"^(tram_stop', $overpassQueryString);

            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 101, 'lat' => 38.7152, 'lon' => -9.1393, 'tags' => ['railway' => 'station', 'name' => 'Bahnhof Rossio', 'ref' => 'V']],
                    ['type' => 'node', 'id' => 102, 'lat' => 38.7167, 'lon' => -9.1400, 'tags' => ['highway' => 'bus_stop', 'name' => 'Haltestelle Praca']],
                    ['type' => 'node', 'id' => 103, 'lat' => 38.72, 'lon' => -9.14, 'tags' => ['shop' => 'bakery', 'name' => 'Baeckerei']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);

        $stops = $gateway->findTransitStops($this->destination(), 10);

        self::assertCount(2, $stops, 'Nur Haltestellen-Kategorien werden uebernommen.');
        self::assertSame('node/101', $stops[0]->externalId);
        self::assertSame('station', $stops[0]->category);
        self::assertSame('V', $stops[0]->lines, 'ref-Tag wird nur uebernommen, wenn OSM es liefert.');
        self::assertSame('bus_stop', $stops[1]->category);
        self::assertNull($stops[1]->lines, 'Ohne ref wird nichts erfunden.');
    }

    /**
     * Stufe 1 (OSM-Volltags): description, opening_hours, website, phone,
     * wikidata, image, cuisine und fee/charge werden von Overpass
     * geliefert und muessen vollstaendig in das Record gemappt werden.
     */
    public function testPoiRecordContainsAllOsmTags(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    [
                        'type' => 'node',
                        'id' => 5,
                        'lat' => 53.86,
                        'lon' => 10.68,
                        'tags' => [
                            'tourism' => 'museum',
                            'name' => 'Holstentor',
                            'description' => 'Stadttor aus dem 15. Jahrhundert.',
                            'opening_hours' => 'Mo-Su 10:00-18:00',
                            'website' => 'https://holstentor.luebeck.de/',
                            'phone' => '+49 451 122',
                            'wikidata' => 'Q1350',
                            'image' => 'Holstentor.jpg',
                            'cuisine' => 'regional',
                            'fee' => 'yes',
                            'charge' => '8 EUR',
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $pois = $gateway->findPointsOfInterest($this->destination(), 10);

        self::assertCount(1, $pois);
        $poi = $pois[0];
        self::assertSame('Stadttor aus dem 15. Jahrhundert.', $poi->description);
        self::assertSame('Mo-Su 10:00-18:00', $poi->openingHours);
        self::assertSame('https://holstentor.luebeck.de/', $poi->website);
        self::assertSame('+49 451 122', $poi->phone);
        self::assertSame('Q1350', $poi->wikidataId);
        self::assertSame('Holstentor.jpg', $poi->imageUrl);
        self::assertSame('regional', $poi->cuisine);
        self::assertSame('kostenpflichtig (8 EUR)', $poi->priceLevel, 'fee plus charge ergibt Kostenpflichtig mit Betrag.');
    }

    public function testPriceLevelMappingWithoutCharge(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 6, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['amenity' => 'restaurant', 'name' => 'Gratis-Imbiss', 'fee' => 'no']],
                    ['type' => 'node', 'id' => 7, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['amenity' => 'restaurant', 'name' => 'Spenden-Imbiss', 'fee' => 'donation']],
                    ['type' => 'node', 'id' => 8, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['amenity' => 'restaurant', 'name' => 'Unbekannt-Imbiss']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $gastronomy = $gateway->findGastronomy($this->destination(), 10);

        self::assertSame('kostenlos', $gastronomy[0]->priceLevel);
        self::assertSame('Spende erbeten', $gastronomy[1]->priceLevel);
        self::assertNull($gastronomy[2]->priceLevel, 'Ohne fee-Tag wird nichts erfunden.');
    }

    public function testActivityRecordContainsAllOsmTags(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    [
                        'type' => 'node',
                        'id' => 9,
                        'lat' => 53.86,
                        'lon' => 10.68,
                        'tags' => [
                            'leisure' => 'park',
                            'name' => 'Stadtpark',
                            'description' => 'Grosser Park im Norden.',
                            'opening_hours' => 'Mo-Su 00:00-24:00',
                            'website' => 'https://park.example/',
                            'contact:phone' => '+49 451 999',
                            'wikidata' => 'Q9999',
                            'image' => 'Park.jpg',
                            'sport' => 'swimming',
                            'fee' => 'yes',
                        ],
                    ],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $activities = $gateway->findActivities($this->destination(), 10);

        self::assertCount(1, $activities);
        $activity = $activities[0];
        self::assertSame('Grosser Park im Norden.', $activity->description);
        self::assertSame('Mo-Su 00:00-24:00', $activity->openingHours);
        self::assertSame('https://park.example/', $activity->website);
        self::assertSame('+49 451 999', $activity->phone, 'contact:phone wird als Alternative gelesen.');
        self::assertSame('Q9999', $activity->wikidataId);
        self::assertSame('Park.jpg', $activity->imageUrl);
        self::assertSame('swimming', $activity->sport);
        self::assertSame('kostenpflichtig', $activity->priceLevel);
    }

    public function testInvalidWikidataTagIsIgnored(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 10, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['tourism' => 'attraction', 'name' => 'Kaputt', 'wikidata' => 'keine-qid']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $pois = $gateway->findPointsOfInterest($this->destination(), 10);

        self::assertNull($pois[0]->wikidataId, 'Ungueltige Q-IDs werden verworfen.');
    }

    public function testAdditionalPoiCategoriesAreMapped(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 21, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['tourism' => 'artwork', 'name' => 'Skulptur']],
                    ['type' => 'node', 'id' => 22, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['historic' => 'ruins', 'name' => 'Burgruine']],
                    ['type' => 'node', 'id' => 23, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['historic' => 'memorial', 'name' => 'Mahnmal']],
                    ['type' => 'node', 'id' => 24, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['historic' => 'fort', 'name' => 'Festungswerk']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $pois = $gateway->findPointsOfInterest($this->destination(), 10);

        $categories = array_map(static fn ($poi): string => $poi->category, $pois);
        self::assertContains('sight', $categories);
        self::assertContains('monument', $categories);
        self::assertContains('castle', $categories);
        self::assertCount(4, $pois);
    }

    public function testAdditionalAccommodationCategoriesAreMapped(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode([
                'elements' => [
                    ['type' => 'node', 'id' => 31, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['tourism' => 'alpine_hut', 'name' => 'Berghuette']],
                    ['type' => 'node', 'id' => 32, 'lat' => 53.86, 'lon' => 10.68, 'tags' => ['tourism' => 'chalet', 'name' => 'Chalet Alpin']],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000);
        $accommodations = $gateway->findAccommodations($this->destination(), 10);

        self::assertCount(2, $accommodations);
        self::assertSame('guest_house', $accommodations[0]->type);
        self::assertSame('guest_house', $accommodations[1]->type);
    }

    public function testSharedHourlyBudgetStopsRequestsAcrossWorkers(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            return new MockResponse(json_encode(['elements' => []], JSON_THROW_ON_ERROR));
        });

        $limiter = new RateLimiterFactory(
            ['id' => 'overpass', 'policy' => 'fixed_window', 'limit' => 1, 'interval' => '1 hour'],
            new InMemoryStorage(),
        );
        $gateway = new OverpassGateway($client, new NullLogger(), 'https://overpass.test/api/interpreter', 0, 15000, $limiter);

        self::assertSame([], $gateway->findPointsOfInterest($this->destination(), 10));

        try {
            $gateway->findAccommodations($this->destination(), 10);
            self::fail('Expected GeoImportException.');
        } catch (GeoImportException $exception) {
            self::assertTrue($exception->isQuotaExceeded());
            self::assertFalse($exception->isRetryable());
            self::assertSame('overpass', $exception->provider());
        }
    }
}
