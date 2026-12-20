<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Destination;
use App\Entity\Place;
use App\Entity\User;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Repository\UserRepository;
use App\Tests\Support\TestDestinationFactory;

/**
 * AP-10: editorial admin area for destinations and places (create, edit,
 * publish/unpublish) with ROLE_ADMIN protection and CSRF.
 */
final class AdminDestinationCrudTest extends FunctionalTestCase
{
    public function testAdminCanCreateAndEditDestination(): void
    {
        $this->loginUser($this->createAdmin('crud-admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/destinations/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Speichern')->form();
        $form['destination_admin[slug]'] = 'hamburg';
        $form['destination_admin[name]'] = 'Hamburg';
        $form['destination_admin[country]'] = 'Deutschland';
        $form['destination_admin[tagline]'] = 'Tor zur Welt';
        $form['destination_admin[description]'] = 'Hafenstadt.';
        $form['destination_admin[bestSeason]'] = 'Sommer';
        $form['destination_admin[recommendedStayDays]'] = '3';
        $publishedField = $form['destination_admin[published]'];
        \assert($publishedField instanceof \Symfony\Component\DomCrawler\Field\ChoiceFormField);
        $publishedField->tick();
        $this->client->submit($form);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $destination = $repository->findOneBySlugIncludingUnpublished('hamburg');
        self::assertNotNull($destination);
        self::assertSame('Hamburg', $destination->getName());
        self::assertTrue($destination->isPublished());
        self::assertTrue($destination->isManualOverride());

        $crawler = $this->client->request('GET', '/admin/destinations/'.$destination->getId().'/edit');
        $form = $crawler->selectButton('Speichern')->form();
        $form['destination_admin[tagline]'] = 'Tor zur Welt ( aktualisiert)';
        $publishedField = $form['destination_admin[published]'];
        \assert($publishedField instanceof \Symfony\Component\DomCrawler\Field\ChoiceFormField);
        $publishedField->untick();
        $this->client->submit($form);

        $this->entityManager()->clear();
        $destination = $repository->findOneBySlugIncludingUnpublished('hamburg');
        self::assertNotNull($destination);
        self::assertFalse($destination->isPublished());
    }

    public function testInvalidSlugIsRejected(): void
    {
        $this->loginUser($this->createAdmin('crud-admin2@example.com'));

        $crawler = $this->client->request('GET', '/admin/destinations/new');
        $form = $crawler->selectButton('Speichern')->form();
        $form['destination_admin[slug]'] = 'Invalid Slug!';
        $form['destination_admin[name]'] = 'X';
        $form['destination_admin[country]'] = 'Y';
        $form['destination_admin[tagline]'] = 'Z';
        $form['destination_admin[description]'] = 'D';
        $form['destination_admin[bestSeason]'] = 'S';
        $form['destination_admin[recommendedStayDays]'] = '1';
        $this->client->submit($form);

        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash-error', 'Ungueltiger oder bereits vergebener Slug');
    }

    public function testTogglePublishRequiresCsrfToken(): void
    {
        $this->loginUser($this->createAdmin('crud-admin3@example.com'));
        $destination = TestDestinationFactory::destination('kopenhagen');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $this->client->request('POST', '/admin/destinations/'.$destination->getId().'/toggle-publish', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminCanToggleDestinationAndPlacePublishing(): void
    {
        $this->loginUser($this->createAdmin('crud-admin4@example.com'));
        $destination = TestDestinationFactory::destination('stockholm');
        $place = TestDestinationFactory::places($destination)[0];
        $this->entityManager()->persist($destination);
        $this->entityManager()->persist($place);
        $this->entityManager()->flush();

        $crawler = $this->client->request('GET', '/admin/destinations/'.$destination->getId());
        $csrf = $crawler
            ->filter('form[action*="'.$destination->getId().'/toggle-publish"] input[name="_token"]')
            ->first()
            ->attr('value');
        self::assertIsString($csrf);

        $this->client->request('POST', '/admin/destinations/'.$destination->getId().'/toggle-publish', ['_token' => $csrf]);
        $this->entityManager()->clear();
        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        $reloaded = $destinationRepository->findOneBySlugIncludingUnpublished('stockholm');
        self::assertNotNull($reloaded);
        self::assertFalse($reloaded->isPublished());

        $placeCrawler = $this->client->request('GET', '/admin/destinations/'.$destination->getId());
        $token = $placeCrawler
            ->filter('form[action*="places/'.$place->getId().'/toggle-publish"] input[name="_token"]')
            ->first()
            ->attr('value');
        self::assertIsString($token);

        $this->client->request('POST', '/admin/destinations/'.$destination->getId().'/places/'.$place->getId().'/toggle-publish', ['_token' => $token]);
        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        $reloadedPlace = $placeRepository->find($place->getId());
        self::assertInstanceOf(Place::class, $reloadedPlace);
        self::assertFalse($reloadedPlace->isPublished());
    }

    public function testAdminCanDeleteDestinationWithRelatedPlaces(): void
    {
        $this->loginUser($this->createAdmin('crud-admin5@example.com'));
        $destination = TestDestinationFactory::destination('oslo-loeschen');
        $place = TestDestinationFactory::places($destination)[0];
        $this->entityManager()->persist($destination);
        $this->entityManager()->persist($place);
        $this->entityManager()->flush();
        $destinationId = (int) $destination->getId();
        $placeId = (int) $place->getId();

        $crawler = $this->client->request('GET', '/admin/destinations/'.$destinationId);
        $csrf = $crawler
            ->filter('form[action*="'.$destinationId.'/delete"] input[name="_token"]')
            ->first()
            ->attr('value');
        self::assertIsString($csrf);

        $this->client->request('POST', '/admin/destinations/'.$destinationId.'/delete', ['_token' => $csrf]);
        $this->client->followRedirect();

        $this->entityManager()->clear();
        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        self::assertNull($destinationRepository->find($destinationId));
        $placeRepository = self::getContainer()->get(PlaceRepository::class);
        \assert($placeRepository instanceof PlaceRepository);
        self::assertNull($placeRepository->find($placeId));
    }

    public function testDeleteRequiresCsrfToken(): void
    {
        $this->loginUser($this->createAdmin('crud-admin6@example.com'));
        $destination = TestDestinationFactory::destination('prag-loeschen');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $this->client->request('POST', '/admin/destinations/'.$destination->getId().'/delete', ['_token' => 'invalid']);

        self::assertResponseStatusCodeSame(403);
        $this->entityManager()->clear();
        $destinationRepository = self::getContainer()->get(DestinationRepository::class);
        \assert($destinationRepository instanceof DestinationRepository);
        self::assertNotNull($destinationRepository->find((int) $destination->getId()));
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        $repository->save($admin);

        return $admin;
    }
}
