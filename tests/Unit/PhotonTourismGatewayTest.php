<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Destination;
use App\Exception\GeoImportException;
use App\Photon\PhotonHttpClient;
use App\Tests\Support\TestDestinationFactory;
use App\Tourism\PhotonTourismGateway;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PhotonTourismGatewayTest extends TestCase
{
    public function testReverseFeaturesAreMappedToExistingTourismDtos(): void
    {
        /** @var list<string> $urls */
        $urls = [];
        $features = $this->features();
        $client = new MockHttpClient(static function (string $method, string $url) use (&$urls, $features): MockResponse {
            self::assertSame('GET', $method);
            $urls[] = $url;

            return new MockResponse(json_encode(['features' => $features], JSON_THROW_ON_ERROR));
        });
        $gateway = new PhotonTourismGateway(new PhotonHttpClient($client, 'https://photon.test', 0), 15000);
        $destination = $this->destination();

        $pois = $gateway->findPointsOfInterest($destination, 10);
        $accommodations = $gateway->findAccommodations($destination, 10);
        $activities = $gateway->findActivities($destination, 10);
        $gastronomy = $gateway->findGastronomy($destination, 10);

        self::assertCount(4, $pois, 'Duplikate und nicht passende OSM-Tags werden ignoriert.');
        self::assertSame('node/1', $pois[0]->externalId);
        self::assertSame('museum', $pois[0]->category);
        self::assertSame('node/5', $pois[1]->externalId);
        self::assertSame('beach', $pois[1]->category);
        self::assertSame('node/6', $pois[2]->externalId);
        self::assertSame('castle', $pois[2]->category);
        self::assertSame('node/8', $pois[3]->externalId);
        self::assertSame('sight', $pois[3]->category);

        self::assertCount(1, $accommodations);
        self::assertSame('way/2', $accommodations[0]->externalId);
        self::assertSame('hotel', $accommodations[0]->type);
        self::assertSame('Hafenstrasse 1 24103 Kiel', $accommodations[0]->address);

        self::assertCount(1, $activities);
        self::assertSame('node/3', $activities[0]->externalId);
        self::assertSame('sports', $activities[0]->category);

        self::assertCount(1, $gastronomy);
        self::assertSame('node/4', $gastronomy[0]->externalId);
        self::assertSame('restaurant', $gastronomy[0]->category);

        self::assertCount(4, $urls);
        self::assertStringContainsString('radius=15000', $urls[0]);
        self::assertStringContainsString('osm_tag=tourism%3Amuseum', $urls[0]);
        self::assertStringContainsString('osm_tag=natural%3Abeach', $urls[0]);
        self::assertStringContainsString('osm_tag=leisure%3Asports_centre', $urls[2]);
        self::assertStringContainsString('osm_tag=amenity%3Arestaurant', $urls[3]);
    }

    public function testFindActivitiesMapsLeisureAndSportTags(): void
    {
        /** @var list<string> $urls */
        $urls = [];
        $client = new MockHttpClient(static function (string $method, string $url) use (&$urls): MockResponse {
            $urls[] = $url;

            return new MockResponse(json_encode(['features' => [
                ['properties' => ['osm_type' => 'N', 'osm_id' => 1, 'osm_key' => 'leisure', 'osm_value' => 'marina', 'name' => 'Yachthafen'], 'geometry' => ['coordinates' => [10.6, 53.8]]],
                ['properties' => ['osm_type' => 'N', 'osm_id' => 2, 'osm_key' => 'sport', 'osm_value' => 'swimming', 'name' => 'Ostseebad'], 'geometry' => ['coordinates' => [10.6, 53.8]]],
                ['properties' => ['osm_type' => 'N', 'osm_id' => 3, 'osm_key' => 'sport', 'osm_value' => 'hiking', 'name' => 'Wanderweg'], 'geometry' => ['coordinates' => [10.6, 53.8]]],
                ['properties' => ['osm_type' => 'N', 'osm_id' => 4, 'osm_key' => 'leisure', 'osm_value' => 'nature_reserve', 'name' => 'Naturschutzgebiet'], 'geometry' => ['coordinates' => [10.6, 53.8]]],
                ['properties' => ['osm_type' => 'N', 'osm_id' => 5, 'osm_key' => 'sport', 'osm_value' => 'unknown_sport', 'name' => 'Ignoriert'], 'geometry' => ['coordinates' => [10.6, 53.8]]],
            ]], JSON_THROW_ON_ERROR));
        });

        $gateway = new PhotonTourismGateway(new PhotonHttpClient($client, 'https://photon.test', 0), 15000);

        $activities = $gateway->findActivities($this->destination(), 10);

        self::assertCount(4, $activities);
        self::assertSame('water_sports', $activities[0]->category);
        self::assertSame('water_sports', $activities[1]->category, 'sport=swimming ist Wassersport.');
        self::assertSame('hiking', $activities[2]->category, 'sport=hiking ist Wandern.');
        self::assertSame('hiking', $activities[3]->category, 'leisure=nature_reserve ist Wandern.');

        self::assertCount(1, $urls);
        self::assertStringContainsString('osm_tag=leisure%3Amarina', $urls[0]);
        self::assertStringContainsString('osm_tag=sport%3Aswimming', $urls[0]);
    }

    public function testDestinationWithoutCoordinatesDoesNotCallApi(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new \LogicException('Must not be called.');
        });
        $gateway = new PhotonTourismGateway(new PhotonHttpClient($client, 'https://photon.test', 0), 15000);

        self::assertSame([], $gateway->findActivities(TestDestinationFactory::destination(), 10));
    }

    public function testInvalidFeatureCollectionIsTranslated(): void
    {
        $client = new MockHttpClient(static fn (): MockResponse => new MockResponse(json_encode(['unexpected' => true], JSON_THROW_ON_ERROR)));
        $gateway = new PhotonTourismGateway(new PhotonHttpClient($client, 'https://photon.test', 0), 15000);

        $this->expectException(GeoImportException::class);
        $gateway->findActivities($this->destination(), 10);
    }

    private function destination(): Destination
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setName('Kiel');
        $destination->setCoordinates(54.3227085, 10.135555);

        return $destination;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function features(): array
    {
        return [
            $this->feature('N', 1, 'tourism', 'museum', 'Stadtmuseum', [10.68, 53.86]),
            $this->feature('N', 1, 'tourism', 'museum', 'Stadtmuseum', [10.68, 53.86]),
            $this->feature('W', 2, 'tourism', 'hotel', 'Hafenhotel', [10.69, 53.87], [
                'street' => 'Hafenstrasse',
                'housenumber' => '1',
                'postcode' => '24103',
                'city' => 'Kiel',
            ]),
            $this->feature('N', 3, 'leisure', 'sports_centre', 'Sportzentrum', [10.7, 53.88]),
            $this->feature('N', 4, 'amenity', 'restaurant', 'Restaurant Hafen', [10.71, 53.89]),
            $this->feature('N', 5, 'natural', 'beach', 'Ostseestrand', [10.72, 53.9]),
            $this->feature('N', 6, 'historic', 'castle', 'Alte Burg', [10.73, 53.91]),
            $this->feature('N', 7, 'amenity', 'bank', 'Bank', [10.74, 53.92]),
            $this->feature('N', 8, 'tourism', 'artwork', 'Kunstwerk', [10.75, 53.93]),
        ];
    }

    /**
     * @param array{float, float} $coordinates
     * @param array<string, string> $extra
     *
     * @return array<string, mixed>
     */
    private function feature(string $type, int $id, string $key, string $value, string $name, array $coordinates, array $extra = []): array
    {
        return [
            'properties' => array_merge([
                'osm_type' => $type,
                'osm_id' => $id,
                'osm_key' => $key,
                'osm_value' => $value,
                'name' => $name,
            ], $extra),
            'geometry' => ['coordinates' => $coordinates],
        ];
    }
}
