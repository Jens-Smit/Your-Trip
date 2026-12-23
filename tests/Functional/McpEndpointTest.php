<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Accommodation;
use App\Entity\Activity;
use App\Entity\DataSource;
use App\Entity\Destination;
use App\Entity\DestinationImage;
use App\Entity\GeoImportRun;
use App\Entity\McpToken;
use App\Entity\Place;
use App\Entity\User;
use App\Repository\AccommodationRepository;
use App\Repository\ActivityRepository;
use App\Repository\DestinationImageRepository;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Repository\McpTokenRepository;
use App\Repository\PlaceRepository;
use App\Tests\Support\TestDestinationFactory;

/**
 * Admin-MCP-Endpunkt (/admin/mcp): Bearer-Token-Authentifizierung und die
 * redaktionellen Tools fuer Destinationen, Orte, Aktivitaeten und
 * Unterkuenfte. Details: docs/MCP.md.
 */
final class McpEndpointTest extends FunctionalTestCase
{
    private const string TOKEN = 'mcp_dev-token-for-tests';

    /** @var list<string> */
    private const array EXPECTED_TOOLS = [
        'get_all_destinations',
        'get_destination',
        'get_places_by_destination',
        'get_place',
        'get_activities_by_destination',
        'get_activity',
        'get_accommodations_by_destination',
        'get_categories',
        'update_destination',
        'enrich_destination',
        'update_place',
        'update_activity',
        'delete_activity',
        'update_accommodation',
        'create_destination',
        'create_place',
        'create_activity',
    ];

    public function testRequestsAreRejectedWithoutValidToken(): void
    {
        $payload = $this->encodeRpc('ping', []);

        $this->client->request('POST', '/admin/mcp', [], [], ['CONTENT_TYPE' => 'application/json'], $payload);
        self::assertResponseStatusCodeSame(401);

        $this->client->request('POST', '/admin/mcp', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer falsches-token',
        ], $payload);
        self::assertResponseStatusCodeSame(401);
    }

    public function testRevokedTokenIsRejected(): void
    {
        $this->seedMcpToken();

        $repository = self::getContainer()->get(McpTokenRepository::class);
        \assert($repository instanceof McpTokenRepository);
        $token = $repository->findActiveByHash(McpToken::hashToken(self::TOKEN));
        self::assertInstanceOf(McpToken::class, $token);

        $token->revoke();
        $this->entityManager()->flush();

        $this->client->request('POST', '/admin/mcp', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.self::TOKEN,
        ], $this->encodeRpc('ping', []));

        self::assertResponseStatusCodeSame(401);
    }

    public function testGetEndpointIsRejected(): void
    {
        $this->seedMcpToken();

        $this->client->request('GET', '/admin/mcp', [], [], ['HTTP_AUTHORIZATION' => 'Bearer '.self::TOKEN]);

        self::assertResponseStatusCodeSame(405);
    }

    public function testInitializeAnnouncesServerAndTools(): void
    {
        $response = $this->rpc('initialize', ['protocolVersion' => '2025-06-18']);

        $result = $response['result'] ?? [];
        self::assertIsArray($result);
        self::assertSame('2025-06-18', $result['protocolVersion'] ?? null);

        $serverInfo = $result['serverInfo'] ?? null;
        self::assertIsArray($serverInfo);
        self::assertSame('YourTrip Admin MCP', $serverInfo['name'] ?? null);

        $response = $this->rpc('tools/list', []);

        $listResult = $response['result'] ?? [];
        self::assertIsArray($listResult);
        $tools = $listResult['tools'] ?? [];
        self::assertIsArray($tools);

        $names = [];
        foreach ($tools as $tool) {
            self::assertIsArray($tool);
            $toolName = $tool['name'] ?? null;
            self::assertIsString($toolName);
            $names[] = $toolName;
        }

        foreach (self::EXPECTED_TOOLS as $expectedTool) {
            self::assertContains($expectedTool, $names);
        }
    }

    public function testUnknownToolReturnsJsonRpcError(): void
    {
        $response = $this->rpc('tools/call', ['name' => 'does_not_exist', 'arguments' => []]);

        $error = $response['error'] ?? null;
        self::assertIsArray($error);

        self::assertSame(-32602, $error['code'] ?? null);
    }

    public function testDestinationReadToolsExposeSeededData(): void
    {
        $this->seedDestination();

        $list = $this->tool('get_all_destinations', []);
        $destinations = $list['destinations'] ?? [];
        self::assertIsArray($destinations);
        self::assertNotEmpty($destinations);

        $first = $destinations[0] ?? null;
        self::assertIsArray($first);
        self::assertSame('lissabon', $first['slug'] ?? null);
        self::assertSame(2, $first['placeCount'] ?? null);
        self::assertSame(2, $first['activityCount'] ?? null);
        self::assertSame(0, $first['accommodationCount'] ?? null);

        $detail = $this->tool('get_destination', ['destination' => 'lissabon']);
        self::assertSame('Lissabon ist die Hauptstadt Portugals.', $detail['description'] ?? null);
        self::assertSame(4, $detail['recommendedStayDays'] ?? null);

        $categories = $this->tool('get_categories', []);
        self::assertArrayHasKey('placeCategories', $categories);
        self::assertArrayHasKey('activityCategories', $categories);
        self::assertArrayHasKey('accommodationTypes', $categories);
    }

    public function testUpdateDestinationChangesTextAndMarksManualOverride(): void
    {
        $this->seedDestination();

        $result = $this->tool('update_destination', [
            'destination' => 'lissabon',
            'tagline' => 'Stadt der sieben Huegel',
            'description' => 'Neue redaktionelle Beschreibung.',
        ]);

        self::assertSame(['tagline', 'description'], $result['updatedFields'] ?? null);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $destination = $repository->findOneBySlugIncludingUnpublished('lissabon');
        self::assertInstanceOf(Destination::class, $destination);
        self::assertSame('Stadt der sieben Huegel', $destination->getTagline());
        self::assertSame('Neue redaktionelle Beschreibung.', $destination->getDescription());
        self::assertTrue($destination->isManualOverride());
        self::assertTrue($destination->isPublished());
    }

    public function testUpdateDestinationCorrectsWikidataIdAndCountry(): void
    {
        $this->seedDestination();

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $destination = $repository->findOneBySlugIncludingUnpublished('lissabon');
        \assert($destination instanceof Destination);
        $destination->setWikidataId('Q157808');
        $destination->setWebsite('https://www.tum.de');
        $destination->setCommonsCategory('Category:Technical University Munich');
        $destination->setImageFileTitle('TUM Main Campus.jpg');
        $this->entityManager()->flush();

        $result = $this->tool('update_destination', [
            'destination' => 'lissabon',
            'wikidataId' => 'Q1726',
            'website' => 'https://www.muenchen.de',
            'country' => 'Deutschland',
        ]);

        self::assertSame(['country', 'wikidataId', 'website'], $result['updatedFields'] ?? null);

        $destination = $repository->findOneBySlugIncludingUnpublished('lissabon');
        \assert($destination instanceof Destination);
        self::assertSame('Q1726', $destination->getWikidataId());
        self::assertSame('https://www.muenchen.de', $destination->getWebsite());
        self::assertSame('Deutschland', $destination->getCountry());
        self::assertNull($destination->getCommonsCategory());
        self::assertNull($destination->getImageFileTitle());
        self::assertTrue($destination->isManualOverride());
    }

    public function testUpdateDestinationRejectsInvalidWikidataId(): void
    {
        $this->seedDestination();

        $response = $this->rpc('tools/call', ['name' => 'update_destination', 'arguments' => [
            'destination' => 'lissabon',
            'wikidataId' => 'München',
        ]]);

        $error = $response['error'] ?? [];
        self::assertIsArray($error);
        self::assertSame(-32602, $error['code'] ?? null);
        $message = $error['message'] ?? null;
        self::assertIsString($message);
        self::assertStringContainsString('wikidataId', $message);
    }

    public function testUpdateDestinationSetsManualImageWithAttribution(): void
    {
        $this->seedDestination();

        $result = $this->tool('update_destination', [
            'destination' => 'lissabon',
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Flensburg_Panorama.jpg',
            'imageAttribution' => 'Foto: Max Mustermann',
            'imageLicense' => 'CC BY-SA 4.0',
        ]);

        self::assertSame(['imageUrl'], $result['updatedFields'] ?? null);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $destination = $repository->findOneBySlugIncludingUnpublished('lissabon');
        \assert($destination instanceof Destination);
        self::assertSame('https://upload.wikimedia.org/wikipedia/commons/1/1f/Flensburg_Panorama.jpg', $destination->getImageUrl());
        self::assertSame('Foto: Max Mustermann', $destination->getImageAttribution());
        self::assertSame('CC BY-SA 4.0', $destination->getImageLicense());
    }

    public function testUpdateDestinationRejectsImageWithoutLicense(): void
    {
        $this->seedDestination();

        $response = $this->rpc('tools/call', ['name' => 'update_destination', 'arguments' => [
            'destination' => 'lissabon',
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Flensburg_Panorama.jpg',
            'imageAttribution' => 'Foto: Max Mustermann',
        ]]);

        $error = $response['error'] ?? [];
        self::assertIsArray($error);
        self::assertSame(-32602, $error['code'] ?? null);
        $message = $error['message'] ?? null;
        self::assertIsString($message);
        self::assertStringContainsString('imageAttribution', $message);
    }

    public function testUpdateDestinationResetImageClearsStateForBackfill(): void
    {
        $this->seedDestination();

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $destination = $repository->findOneBySlugIncludingUnpublished('lissabon');
        \assert($destination instanceof Destination);
        $destination->setImage('https://example.org/archivfoto.jpg', 'Archiv', 'Public Domain');
        $destination->setImageFileTitle('Historisches Archivfoto.jpg');
        $destination->setImageLookupAttempts(2);

        $entityManager = $this->entityManager();
        $galleryImage = new DestinationImage(
            $destination,
            'https://example.org/archivfoto.jpg',
            'Archiv',
            'Public Domain',
            DataSource::WIKIMEDIA_COMMONS,
            true,
        );
        $galleryImage->markFetched(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
        $entityManager->persist($galleryImage);
        $entityManager->flush();

        $result = $this->tool('update_destination', [
            'destination' => 'lissabon',
            'resetImage' => true,
        ]);

        self::assertSame(['resetImage'], $result['updatedFields'] ?? null);

        $destination = $repository->findOneBySlugIncludingUnpublished('lissabon');
        \assert($destination instanceof Destination);
        self::assertNull($destination->getImageUrl());
        self::assertNull($destination->getImageAttribution());
        self::assertNull($destination->getImageLicense());
        self::assertNull($destination->getImageFileTitle());
        self::assertSame(0, $destination->getImageLookupAttempts());

        $imageRepository = self::getContainer()->get(DestinationImageRepository::class);
        \assert($imageRepository instanceof DestinationImageRepository);
        self::assertSame([], $imageRepository->findMainImages($destination));
    }

    public function testEnrichDestinationTriggersEnrichmentRun(): void
    {
        \App\Tests\Support\FakeTourismDataGateway::reset();
        \App\Tests\Support\FakeDestinationImageGateway::reset();

        $destination = TestDestinationFactory::destination('lissabon');
        $destination->setCoordinates(38.7223, -9.1393);
        $entityManager = $this->entityManager();
        $entityManager->persist($destination);
        $entityManager->flush();

        $result = $this->tool('enrich_destination', [
            'destination' => 'lissabon',
            'force' => true,
        ]);

        $destinationResult = $result['destination'] ?? null;
        self::assertIsArray($destinationResult);
        self::assertSame('lissabon', $destinationResult['slug'] ?? null);
        self::assertTrue($result['force'] ?? false);

        $runRepository = self::getContainer()->get(GeoImportRunRepository::class);
        \assert($runRepository instanceof GeoImportRunRepository);
        $matching = array_values(array_filter(
            $runRepository->findRecent(20),
            static fn (GeoImportRun $run): bool => $run->getScope() === GeoImportRun::SCOPE_ENRICH
                && $run->getSubject() === 'lissabon'
                && $run->getStatus() === GeoImportRun::STATUS_COMPLETED,
        ));
        self::assertNotEmpty($matching);
    }

    public function testPlaceToolsListFilterAndUpdate(): void
    {
        [$destination, $place, $restaurant] = $this->seedLuebeck();

        $all = $this->tool('get_places_by_destination', ['destination' => 'luebeck']);
        self::assertSame(2, $all['total'] ?? null);

        $filtered = $this->tool('get_places_by_destination', [
            'destination' => 'luebeck',
            'category' => 'restaurant',
        ]);
        self::assertSame(1, $filtered['total'] ?? null);

        $filteredPlaces = $filtered['places'] ?? [];
        self::assertIsArray($filteredPlaces);
        self::assertNotEmpty($filteredPlaces);
        $firstFilteredPlace = $filteredPlaces[0] ?? null;
        self::assertIsArray($firstFilteredPlace);
        self::assertSame('Schiffergesellschaft', $firstFilteredPlace['name'] ?? null);

        $detail = $this->tool('get_place', ['id' => $place->getId()]);
        self::assertSame('Altes Stadttor aus Backstein.', $detail['description'] ?? null);

        $updateResult = $this->tool('update_place', [
            'id' => $place->getId(),
            'description' => 'Ueberarbeitete Beschreibung des Holstentors.',
            'openingHours' => '10:00-18:00',
        ]);
        self::assertTrue($updateResult['manualOverride'] ?? null);

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        $reloaded = $placeRepository->find($place->getId());
        self::assertInstanceOf(Place::class, $reloaded);
        self::assertSame('Ueberarbeitete Beschreibung des Holstentors.', $reloaded->getDescription());
        self::assertSame('10:00-18:00', $reloaded->getOpeningHours());
        self::assertTrue($reloaded->isManualOverride());
        self::assertTrue($reloaded->isPublished());
    }

    public function testCreatePlaceGeneratesUniqueSlugAndOverrides(): void
    {
        $this->seedLuebeck();

        $created = $this->tool('create_place', [
            'destination' => 'luebeck',
            'name' => 'Neues Museum',
            'category' => 'museum',
            'description' => 'Redaktionell angelegtes Museum.',
            'latitude' => 53.865,
            'longitude' => 10.687,
            'visitDurationMinutes' => 90,
        ]);
        self::assertSame('neues-museum', $created['slug'] ?? null);

        $second = $this->tool('create_place', [
            'destination' => 'luebeck',
            'name' => 'Neues Museum',
            'category' => 'museum',
            'description' => 'Zweites Museum mit gleichem Namen.',
            'latitude' => 53.865,
            'longitude' => 10.687,
        ]);
        self::assertSame('neues-museum-2', $second['slug'] ?? null);

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        $place = $placeRepository->findOneBy(['slug' => 'neues-museum']);
        self::assertInstanceOf(Place::class, $place);
        self::assertTrue($place->isManualOverride());
        self::assertTrue($place->isPublished());
        self::assertSame(90, $place->getVisitDurationMinutes());
    }

    public function testCreateDestinationSeedsEditorialData(): void
    {
        $created = $this->tool('create_destination', [
            'slug' => 'koeln',
            'name' => 'Köln',
            'country' => 'Deutschland',
            'tagline' => 'Domstadt am Rhein.',
            'description' => 'Köln lebt rund um den gotischen Dom.',
            'bestSeason' => 'Mai bis September',
            'latitude' => 50.9375,
            'longitude' => 6.9603,
            'recommendedStayDays' => 3,
        ]);

        $detail = $created['destination'] ?? null;
        self::assertIsArray($detail);
        self::assertSame('koeln', $detail['slug'] ?? null);
        self::assertSame('Köln', $detail['name'] ?? null);
        self::assertSame('Deutschland', $detail['country'] ?? null);
        self::assertSame('Domstadt am Rhein.', $detail['tagline'] ?? null);
        self::assertSame(3, $detail['recommendedStayDays'] ?? null);
        self::assertSame(50.9375, $detail['latitude'] ?? null);
        self::assertTrue($detail['manualOverride'] ?? false);
        self::assertTrue($detail['published'] ?? false);

        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        $destination = $destinationRepository->findOneBySlugIncludingUnpublished('koeln');
        self::assertInstanceOf(Destination::class, $destination);
        self::assertTrue($destination->isManualOverride());
        self::assertTrue($destination->isPublished());
        self::assertSame('Domstadt am Rhein.', $destination->getTagline());

        $place = $this->tool('create_place', [
            'destination' => 'koeln',
            'name' => 'Kölner Dom',
            'category' => 'sight',
            'description' => 'UNESCO-Welterbe und Wahrzeichen der Stadt.',
            'latitude' => 50.9413,
            'longitude' => 6.9583,
        ]);
        self::assertSame('koelner-dom', $place['slug'] ?? null);
    }

    public function testCreateDestinationRejectsDuplicateAndInvalidSlug(): void
    {
        $this->seedDestination();

        $duplicate = $this->rpc('tools/call', ['name' => 'create_destination', 'arguments' => [
            'slug' => 'lissabon',
            'name' => 'Lissabon',
            'country' => 'Portugal',
            'tagline' => 'Duplikat.',
            'description' => 'Dieser Slug existiert bereits.',
            'bestSeason' => 'Mai bis September',
        ]]);
        $duplicateError = $duplicate['error'] ?? [];
        self::assertIsArray($duplicateError);
        self::assertSame(-32602, $duplicateError['code'] ?? null);
        $duplicateMessage = $duplicateError['message'] ?? null;
        self::assertIsString($duplicateMessage);
        self::assertStringContainsString('existiert bereits', $duplicateMessage);

        $invalid = $this->rpc('tools/call', ['name' => 'create_destination', 'arguments' => [
            'slug' => 'Köln',
            'name' => 'Köln',
            'country' => 'Deutschland',
            'tagline' => 'Ungültiger Slug.',
            'description' => 'Großbuchstaben sind nicht erlaubt.',
            'bestSeason' => 'Mai bis September',
        ]]);
        $invalidError = $invalid['error'] ?? [];
        self::assertIsArray($invalidError);
        self::assertSame(-32602, $invalidError['code'] ?? null);
        $invalidMessage = $invalidError['message'] ?? null;
        self::assertIsString($invalidMessage);
        self::assertStringContainsString('slug', $invalidMessage);
    }

    public function testUpdateActivityDeactivatesAndHidesFromPublicQueries(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $activity = new Activity($destination, 'Hafenrundfahrt', Activity::CATEGORY_TOUR, 54.09, 10.16);

        $entityManager = $this->entityManager();
        $entityManager->persist($destination);
        $entityManager->persist($activity);
        $entityManager->flush();

        $result = $this->tool('update_activity', [
            'id' => $activity->getId(),
            'published' => false,
        ]);

        self::assertSame(['published'], $result['updatedFields'] ?? null);

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        $reloaded = $activityRepository->find($activity->getId());
        \assert($reloaded instanceof Activity);
        self::assertFalse($reloaded->isPublished());
        self::assertSame([], $activityRepository->findByDestinationRanked($destination));
        self::assertSame(0, $activityRepository->countPublishedForDestination($destination));
        self::assertSame(1, $activityRepository->countForDestination($destination));

        $detail = $this->tool('get_activity', ['id' => $activity->getId()]);
        self::assertFalse($detail['published'] ?? null);
    }

    public function testDeleteActivityRemovesRecord(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $activity = new Activity($destination, 'Hafenrundfahrt', Activity::CATEGORY_TOUR, 54.09, 10.16);

        $entityManager = $this->entityManager();
        $entityManager->persist($destination);
        $entityManager->persist($activity);
        $entityManager->flush();
        $activityId = $activity->getId();
        \assert($activityId !== null);

        $result = $this->tool('delete_activity', ['id' => $activityId]);

        self::assertSame('Hafenrundfahrt', $result['name'] ?? null);

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        self::assertNull($activityRepository->find($activityId));
    }

    public function testActivityToolsReadUpdateAndCreate(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $activity = new Activity($destination, 'Hafenrundfahrt', Activity::CATEGORY_TOUR, 54.09, 10.16);

        $entityManager = $this->entityManager();
        $entityManager->persist($destination);
        $entityManager->persist($activity);
        $entityManager->flush();

        $list = $this->tool('get_activities_by_destination', ['destination' => 'kiel']);
        self::assertSame(1, $list['total'] ?? null);

        $activities = $list['activities'] ?? [];
        self::assertIsArray($activities);
        self::assertNotEmpty($activities);
        $first = $activities[0] ?? null;
        self::assertIsArray($first);
        self::assertSame('Hafenrundfahrt', $first['name'] ?? null);

        $this->tool('update_activity', [
            'id' => $activity->getId(),
            'description' => 'Zweistuendige Rundfahrt durch die Foerde.',
            'category' => 'tour',
        ]);

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        $reloaded = $activityRepository->find($activity->getId());
        self::assertInstanceOf(Activity::class, $reloaded);
        self::assertSame('Zweistuendige Rundfahrt durch die Foerde.', $reloaded->getDescription());
        self::assertTrue($reloaded->isManualOverride());

        $created = $this->tool('create_activity', [
            'destination' => 'kiel',
            'name' => 'Wattwanderung',
            'category' => 'hiking',
            'description' => 'Gefuehrte Tour.',
            'latitude' => 54.4,
            'longitude' => 10.2,
        ]);
        self::assertNotNull($created['id'] ?? null);
    }

    public function testAccommodationToolsReadAndUpdate(): void
    {
        $destination = TestDestinationFactory::destination('flensburg');
        $accommodation = new Accommodation($destination, 'Hafenhotel', Accommodation::TYPE_HOTEL, 54.78, 9.43);

        $entityManager = $this->entityManager();
        $entityManager->persist($destination);
        $entityManager->persist($accommodation);
        $entityManager->flush();

        $list = $this->tool('get_accommodations_by_destination', ['destination' => 'flensburg']);
        self::assertSame(1, $list['total'] ?? null);

        $accommodations = $list['accommodations'] ?? [];
        self::assertIsArray($accommodations);
        self::assertNotEmpty($accommodations);
        $first = $accommodations[0] ?? null;
        self::assertIsArray($first);
        self::assertSame('Hafenhotel', $first['name'] ?? null);

        $this->tool('update_accommodation', ['id' => $accommodation->getId(), 'address' => 'Hafenstrasse 1']);

        $repository = self::getContainer()->get(AccommodationRepository::class);
        \assert($repository instanceof AccommodationRepository);
        $reloaded = $repository->find($accommodation->getId());
        self::assertInstanceOf(Accommodation::class, $reloaded);
        self::assertSame('Hafenstrasse 1', $reloaded->getAddress());
        self::assertTrue($reloaded->isManualOverride());
    }

    public function testMissingEntityReportsToolError(): void
    {
        $response = $this->rpc('tools/call', ['name' => 'get_place', 'arguments' => ['id' => 99999]]);

        $result = $response['result'] ?? [];
        self::assertIsArray($result);
        self::assertTrue($result['isError'] ?? false);
    }

    /**
     * @return array{0: Destination, 1: Place, 2: Place}
     */
    private function seedLuebeck(): array
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $place = new Place($destination, 'holstentor', 'Holstentor', 'sight', 'Altes Stadttor aus Backstein.', 53.866, 10.688);
        $restaurant = new Place($destination, 'schiffergesellschaft', 'Schiffergesellschaft', 'restaurant', 'Traditionslokal.', 53.868, 10.686);

        $entityManager = $this->entityManager();
        $entityManager->persist($destination);
        $entityManager->persist($place);
        $entityManager->persist($restaurant);
        $entityManager->flush();

        return [$destination, $place, $restaurant];
    }

    /**
     * Legt den Test-Token wie produktiv als Datensatz in der mcp_token-
     * Tabelle an (SHA-256-Hash, Ersteller-Konto); die Verwaltungsoberfläche
     * deckt AdminMcpTokenTest ab.
     */
    private function seedMcpToken(): void
    {
        $repository = self::getContainer()->get(McpTokenRepository::class);
        \assert($repository instanceof McpTokenRepository);

        if ($repository->findActiveByHash(McpToken::hashToken(self::TOKEN)) !== null) {
            return;
        }

        $entityManager = $this->entityManager();
        $user = new User('mcp-admin@example.com');
        $entityManager->persist($user);

        $token = new McpToken();
        $token->setName('PHPUnit');
        $token->setTokenHash(McpToken::hashToken(self::TOKEN));
        $token->setUser($user);
        $token->setCreatedAt(new \DateTimeImmutable());
        $entityManager->persist($token);
        $entityManager->flush();
    }

    public function testUpdatePlaceSetsImageWithAttributionAndClearsIt(): void
    {
        $this->seedDestination();

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        $seededPlace = $placeRepository->findOneBy([], ['id' => 'ASC']);
        \assert($seededPlace instanceof Place);
        $placeId = $seededPlace->getId();
        \assert($placeId !== null);

        $result = $this->tool('update_place', [
            'id' => $placeId,
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Torre_de_Belem.jpg',
            'imageAttribution' => 'Foto: Max Mustermann',
            'imageLicense' => 'CC BY-SA 4.0',
        ]);

        $updatedFields = $result['updatedFields'] ?? [];
        self::assertIsArray($updatedFields);
        self::assertContains('imageUrl', $updatedFields);

        $repository = self::getContainer()->get(PlaceRepository::class);
        \assert($repository instanceof PlaceRepository);
        $place = $repository->find($placeId);
        \assert($place instanceof Place);
        self::assertSame('https://upload.wikimedia.org/wikipedia/commons/1/1f/Torre_de_Belem.jpg', $place->getImageUrl());
        self::assertSame('Foto: Max Mustermann', $place->getImageAttribution());
        self::assertSame('CC BY-SA 4.0', $place->getImageLicense());

        $detail = $this->tool('get_place', ['id' => $placeId]);
        self::assertSame('Foto: Max Mustermann', $detail['imageAttribution'] ?? null);
        self::assertSame('CC BY-SA 4.0', $detail['imageLicense'] ?? null);

        $this->tool('update_place', ['id' => $placeId, 'imageUrl' => '']);

        $cleared = $repository->find($placeId);
        \assert($cleared instanceof Place);
        self::assertNull($cleared->getImageUrl());
        self::assertNull($cleared->getImageAttribution());
        self::assertNull($cleared->getImageLicense());
    }

    public function testUpdatePlaceRejectsImageWithoutLicense(): void
    {
        $this->seedDestination();

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        $seededPlace = $placeRepository->findOneBy([], ['id' => 'ASC']);
        \assert($seededPlace instanceof Place);
        $placeId = $seededPlace->getId();
        \assert($placeId !== null);

        $response = $this->rpc('tools/call', ['name' => 'update_place', 'arguments' => [
            'id' => $placeId,
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Torre_de_Belem.jpg',
            'imageAttribution' => 'Foto: Max Mustermann',
        ]]);

        $error = $response['error'] ?? [];
        self::assertIsArray($error);
        self::assertSame(-32602, $error['code'] ?? null);
    }

    public function testUpdateActivitySetsImageWithAttributionAndClearsIt(): void
    {
        $this->seedDestination();

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        $activity = $activityRepository->findOneBy([], ['id' => 'ASC']);
        \assert($activity instanceof Activity);
        $id = $activity->getId();
        \assert($id !== null);

        $result = $this->tool('update_activity', [
            'id' => $id,
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Surfen.jpg',
            'imageAttribution' => 'Foto: Erika Muster',
            'imageLicense' => 'CC BY 4.0',
        ]);

        $updatedFields = $result['updatedFields'] ?? [];
        self::assertIsArray($updatedFields);
        self::assertContains('imageUrl', $updatedFields);
        self::assertSame('Foto: Erika Muster', $activity->getImageAttribution());
        self::assertSame('CC BY 4.0', $activity->getImageLicense());

        $detail = $this->tool('get_activity', ['id' => $id]);
        self::assertSame('Foto: Erika Muster', $detail['imageAttribution'] ?? null);
        self::assertSame('CC BY 4.0', $detail['imageLicense'] ?? null);

        $this->tool('update_activity', ['id' => $id, 'imageUrl' => '']);

        $cleared = $activityRepository->find($id);
        \assert($cleared instanceof Activity);
        self::assertNull($cleared->getImageUrl());
        self::assertNull($cleared->getImageAttribution());
        self::assertNull($cleared->getImageLicense());
    }

    public function testCreatePlaceAndActivityStoreInitialImage(): void
    {
        $this->seedDestination();

        $createdPlace = $this->tool('create_place', [
            'destination' => 'lissabon',
            'name' => 'Miradouro da Senhora do Monte',
            'category' => 'viewpoint',
            'description' => 'Aussichtspunkt mit Panoramablick.',
            'latitude' => 38.7178,
            'longitude' => -9.1349,
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Miradouro.jpg',
            'imageAttribution' => 'Foto: Tourist',
            'imageLicense' => 'CC BY-SA 4.0',
        ]);

        $placeId = $createdPlace['id'] ?? null;
        self::assertIsInt($placeId);

        $repository = self::getContainer()->get(PlaceRepository::class);
        \assert($repository instanceof PlaceRepository);
        $place = $repository->find($placeId);
        \assert($place instanceof Place);
        self::assertSame('https://upload.wikimedia.org/wikipedia/commons/1/1f/Miradouro.jpg', $place->getImageUrl());
        self::assertSame('Foto: Tourist', $place->getImageAttribution());
        self::assertSame('CC BY-SA 4.0', $place->getImageLicense());

        $createdActivity = $this->tool('create_activity', [
            'destination' => 'lissabon',
            'name' => 'Tram-Fahrt Linha 28',
            'category' => 'tour',
            'latitude' => 38.7118,
            'longitude' => -9.1400,
            'imageUrl' => 'https://upload.wikimedia.org/wikipedia/commons/1/1f/Tram28.jpg',
            'imageAttribution' => 'Foto: Tourist',
            'imageLicense' => 'CC BY-SA 4.0',
        ]);

        $activityId = $createdActivity['id'] ?? null;
        self::assertIsInt($activityId);

        $activityRepository = self::getContainer()->get(ActivityRepository::class);
        \assert($activityRepository instanceof ActivityRepository);
        $activity = $activityRepository->find($activityId);
        \assert($activity instanceof Activity);
        self::assertSame('https://upload.wikimedia.org/wikipedia/commons/1/1f/Tram28.jpg', $activity->getImageUrl());
        self::assertSame('Foto: Tourist', $activity->getImageAttribution());
        self::assertSame('CC BY-SA 4.0', $activity->getImageLicense());
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function rpc(string $method, array $params): array
    {
        $this->seedMcpToken();

        $this->client->request('POST', '/admin/mcp', [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_AUTHORIZATION' => 'Bearer '.self::TOKEN,
        ], $this->encodeRpc($method, $params));

        self::assertResponseIsSuccessful();

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param array<string, mixed> $params
     */
    private function encodeRpc(string $method, array $params): string
    {
        return (string) json_encode(
            ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params],
            JSON_THROW_ON_ERROR,
        );
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed>
     */
    private function tool(string $name, array $arguments): array
    {
        $response = $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments]);

        $result = $response['result'] ?? [];
        self::assertIsArray($result);
        self::assertFalse($result['isError'] ?? true);

        $content = $result['content'] ?? [];
        self::assertIsArray($content);
        self::assertNotEmpty($content);

        $first = $content[0] ?? null;
        self::assertIsArray($first);

        $text = $first['text'] ?? null;
        self::assertIsString($text);

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }
}