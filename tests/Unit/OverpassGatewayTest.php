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
}
