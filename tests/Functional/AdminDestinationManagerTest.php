<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\GeoImportRun;
use App\Entity\User;
use App\Geo\Dto\CityRecord;
use App\Geo\Dto\CountryRecord;
use App\Repository\DestinationRepository;
use App\Repository\GeoImportRunRepository;
use App\Repository\PlaceRepository;
use App\Tests\Support\FakeGeoDataGateway;
use App\Tests\Support\FakeTourismDataGateway;
use App\Tests\Support\TestDestinationFactory;

final class AdminDestinationManagerTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $geoGateway = self::getContainer()->get(FakeGeoDataGateway::class);
        \assert($geoGateway instanceof FakeGeoDataGateway);
        $geoGateway->reset();

        $tourismGateway = self::getContainer()->get(FakeTourismDataGateway::class);
        \assert($tourismGateway instanceof FakeTourismDataGateway);
        $tourismGateway->reset();
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/destinations');

        self::assertResponseRedirects('/login');
    }

    public function testNonAdminUserIsDenied(): void
    {
        $this->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/admin/destinations');

        self::assertResponseStatusCodeSame(403);
    }

    public function testIndexListsDestinationsDataSourcesAndRuns(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));
        $this->seedDestination();

        $crawler = $this->client->request('GET', '/admin/destinations');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Destination-Manager', $crawler->html());
        self::assertStringContainsString('Lissabon', $crawler->html());
    }

    public function testContinentImportRunsAsynchronouslyAndIsTraceable(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));
        $this->seedGermanyInFakeGateway();

        $this->client->request('GET', '/admin/destinations');
        $token = $this->csrfTokenFromForm('GET', '/admin/destinations', 'form[action*="import/continent"] input[name="_token"]');

        $this->client->request('POST', '/admin/destinations/import/continent', [
            '_token' => $token,
            'continent' => 'EU',
        ]);

        self::assertResponseRedirects('/admin/destinations');
        $crawler = $this->client->followRedirect();
        self::assertStringContainsString('asynchron gestartet', $crawler->html());

        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        $luebeck = $destinationRepository->findOneBySlugIncludingUnpublished('luebeck');
        self::assertNotNull($luebeck, 'Der synchron verarbeitete Import (Test-Transport) muss die Destination anlegen.');

        $runRepository = self::getContainer()->get(GeoImportRunRepository::class);
        \assert($runRepository instanceof GeoImportRunRepository);
        $runs = $runRepository->findRecent(10);
        self::assertNotSame([], $runs);
        foreach ($runs as $run) {
            self::assertSame(GeoImportRun::STATUS_COMPLETED, $run->getStatus());
        }
    }

    public function testEnrichActionStartsEnrichmentForDestination(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));
        $destination = TestDestinationFactory::destination('luebeck');
        $destination->setName('Luebeck');
        $destination->setCoordinates(53.8656, 10.6846);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $tourismGateway = self::getContainer()->get(FakeTourismDataGateway::class);
        \assert($tourismGateway instanceof FakeTourismDataGateway);
        $tourismGateway->pois = [
            new \App\Tourism\Dto\PoiRecord('node/1', 'Holstentor', 'sight', 53.8656, 10.6846),
        ];

        $crawler = $this->client->request('GET', '/admin/destinations/' . (string) $destination->getId());
        self::assertResponseIsSuccessful();

        $token = $crawler
            ->filter('form[action*="/enrich"] input[name="_token"]')
            ->first()
            ->attr('value');
        \assert(is_string($token));

        $this->client->request('POST', '/admin/destinations/' . (string) $destination->getId() . '/enrich', [
            '_token' => $token,
        ]);

        self::assertResponseRedirects();

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        self::assertSame(1, $placeRepository->countForDestination($destination));
    }

    public function testCsvExportAndImport(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));
        $this->seedDestination();

        $this->client->request('GET', '/admin/destinations/csv/export');

        self::assertResponseIsSuccessful();
        $csv = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('slug,name,country', $csv);
        self::assertStringContainsString('lissabon', $csv);

        $crawler = $this->client->request('GET', '/admin/destinations');
        $token = $crawler->filter('form[action*="csv/import"] input[name="_token"]')->first()->attr('value');
        \assert(is_string($token));

        $this->client->request('POST', '/admin/destinations/csv/import', [
            '_token' => $token,
            'csv' => 'slug,name,country,latitude,longitude,tagline,description,best_season,recommended_stay_days' . "\n"
                . 'hamburg,Hamburg,Deutschland,53.5511,9.9937,Tor zur Welt,Handgepflegtes Reiseziel,,3',
        ]);

        self::assertResponseRedirects('/admin/destinations');

        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        $hamburg = $destinationRepository->findOneBySlugIncludingUnpublished('hamburg');
        self::assertNotNull($hamburg);
        self::assertTrue($hamburg->isManualOverride());
    }

    public function testMergeMovesContentAndRemovesDuplicate(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $source = TestDestinationFactory::destination('luebeck');
        $source->setName('Luebeck');
        $target = TestDestinationFactory::destination('luebeck-2');
        $target->setName('Luebeck (neu)');
        $this->entityManager()->persist($source);
        $this->entityManager()->persist($target);

        $place = new \App\Entity\Place($source, 'holstentor', 'Holstentor', 'sight', 'Wehrturm.', 53.8656, 10.6846);
        $this->entityManager()->persist($place);
        $this->entityManager()->flush();

        $crawler = $this->client->request('GET', '/admin/destinations/' . (string) $source->getId());
        $token = $crawler->filter('form[action*="/merge"] input[name="_token"]')->first()->attr('value');
        \assert(is_string($token));

        $this->client->request('POST', '/admin/destinations/' . (string) $source->getId() . '/merge', [
            '_token' => $token,
            'target' => (string) $target->getId(),
        ]);

        self::assertResponseRedirects('/admin/destinations/' . (string) $target->getId());

        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        self::assertSame(1, $placeRepository->countForDestination($target));

        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        self::assertNull($destinationRepository->findOneBySlugIncludingUnpublished('luebeck'));
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);

        $repository = self::getContainer()->get(\App\Repository\UserRepository::class);
        \assert($repository instanceof \App\Repository\UserRepository);
        $repository->save($admin);

        return $admin;
    }

    private function seedGermanyInFakeGateway(): void
    {
        $geoGateway = self::getContainer()->get(FakeGeoDataGateway::class);
        \assert($geoGateway instanceof FakeGeoDataGateway);
        $geoGateway->addCountry(new CountryRecord(2921044, 'DE', 'Deutschland', 51.0, 10.0));
        $geoGateway->addCity(new CityRecord(2879139, 'Luebeck', 'DE', 53.8656, 10.6846, 216253, null));
    }
}
