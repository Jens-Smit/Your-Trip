<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use App\Entity\Place;
use App\Entity\Trip;
use App\Entity\TripActivity;
use App\Entity\TripDay;
use App\Entity\TripPlanningSession;
use App\Entity\User;
use App\Repository\TripRepository;
use App\Tests\Support\TestDestinationFactory;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Nutzerwunsch: Reisen (auch Basis-Entwürfe ohne KI) werden zuverlässig
 * unter "Meine Reisen" gespeichert, jeder Tag erhält eine eigene Karte
 * mit Tagesroute, Aktivitäten/Orte lassen sich mit Ortsbezug hinzufügen
 * und ein einzelner Tag kann per KI angepasst (Vorschlag + Bestätigung)
 * werden.
 */
final class TripDayEditTest extends FunctionalTestCase
{
    public function testCompletedDraftIsAutoSavedToAccountOnResultPage(): void
    {
        $this->seedDestination();

        $user = $this->createUser('auto-save@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, false, false);

        $request = new TripPlanningRequest();
        $session = new TripPlanningSession(str_repeat('a', 64), 'lissabon', $request, false);
        $session->setUser($user);
        $session->setTrip($trip);
        $session->setUsedAi(false);
        $session->setStatus('completed');
        $entityManager->persist($session);
        $entityManager->flush();

        $this->loginUser($user);
        $this->client->request('GET', '/plan/'.str_repeat('a', 64));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Meine Reisen', (string) $this->client->getResponse()->getContent());

        $repository = self::getContainer()->get(TripRepository::class);
        \assert($repository instanceof TripRepository);
        $savedTrip = $repository->find((int) $trip->getId());
        \assert($savedTrip instanceof Trip);
        self::assertNotNull($savedTrip->getUser());
        self::assertSame($user->getId(), $savedTrip->getUser()->getId());
    }

    public function testItineraryRendersOneDayMapPerDay(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-map@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, true);

        $this->loginUser($user);
        $crawler = $this->client->request('GET', '/trips/'.(string) $trip->getId().'/itinerary');

        self::assertResponseIsSuccessful();
        self::assertSame(2, $crawler->filter('[data-day-map]')->count());
        self::assertStringContainsString('Tages-Karte', (string) $this->client->getResponse()->getContent());
    }

    public function testAddActivityWithPlaceBindsPlaceAndShowsItOnDayMap(): void
    {
        $this->seedDestination();

        $user = $this->createUser('place-bind@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, true);

        $this->loginUser($user);
        $tripId = (string) $trip->getId();

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.$tripId.'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$tripId.'/activities', [
            '_token' => $addToken,
            'title' => 'Torre besichtigen',
            'dayIndex' => '1',
            'startMinutes' => '600',
            'durationMinutes' => '90',
            'placeSlug' => 'torre-de-belem',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $managedTrip = $entityManager->find(Trip::class, (int) $trip->getId());
        \assert($managedTrip instanceof Trip);
        $day = $managedTrip->getDays()->filter(
            static fn (TripDay $candidate): bool => $candidate->getDayIndex() === 1,
        )->first();
        \assert($day instanceof TripDay);

        $found = false;
        foreach ($day->getActivities() as $activity) {
            \assert($activity instanceof TripActivity);
            if ($activity->getTitle() === 'Torre besichtigen') {
                $place = $activity->getPlace();
                self::assertInstanceOf(Place::class, $place);
                self::assertSame('torre-de-belem', $place->getSlug());
                $found = true;
            }
        }
        self::assertTrue($found, 'Die hinzugefügte Aktivität muss an den gewählten Ort gebunden sein.');
    }

    public function testAddActivityWithPlaceFromOtherDestinationIsRejected(): void
    {
        $this->seedDestination();

        $user = $this->createUser('foreign-place@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);
        $trip = $this->createTrip($entityManager, $user, $destination, true);

        $other = TestDestinationFactory::destination('porto');
        $entityManager->persist($other);
        $otherPlace = new Place($other, 'riberia', 'Ribeira', 'sight', 'Uferpromenade.', 41.1408, -8.6110);
        $entityManager->persist($otherPlace);
        $entityManager->flush();

        $this->loginUser($user);
        $tripId = (string) $trip->getId();

        $addToken = $this->csrfTokenFromForm('GET', '/trips/'.$tripId.'/itinerary', 'form[action$="/activities"] input[name="_token"]');

        $this->client->request('POST', '/trips/'.$tripId.'/activities', [
            '_token' => $addToken,
            'title' => 'Falscher Ort',
            'dayIndex' => '1',
            'startMinutes' => '600',
            'durationMinutes' => '60',
            'placeSlug' => 'riberia',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('gehört nicht zum Reiseziel', (string) $this->client->getResponse()->getContent());
    }

    public function testDayAiProposeShowsProposalAndConfirmAppliesIt(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-ai@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);
        $trip = $this->createTrip($entityManager, $user, $destination, true);

        $this->loginUser($user);
        $tripId = (string) $trip->getId();

        $page = $this->client->request('GET', '/trips/'.$tripId.'/itinerary');
        $proposeToken = $page
            ->filter('form[action$="/days/1/ai/propose"] input[name="_token"]')
            ->first()
            ->attr('value');
        \assert(is_string($proposeToken));

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/ai/propose', [
            '_token' => $proposeToken,
            'instruction' => 'Bitte mehr Sehenswürdigkeiten einbauen.',
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('KI-Vorschlag für Tag 1', (string) $this->client->getResponse()->getContent());

        $confirmPage = $this->client->request('GET', '/trips/'.$tripId.'/itinerary');
        $confirmToken = $confirmPage
            ->filter('form[action$="/days/1/ai/confirm"] input[name="_token"]')
            ->first()
            ->attr('value');
        \assert(is_string($confirmToken));

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/ai/confirm', [
            '_token' => $confirmToken,
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('gemäß deinem KI-Vorschlag angepasst', (string) $this->client->getResponse()->getContent());

        $entityManager->clear();
        $managedTrip = $entityManager->find(Trip::class, (int) $trip->getId());
        \assert($managedTrip instanceof Trip);
        $day = $managedTrip->getDays()->filter(
            static fn (TripDay $candidate): bool => $candidate->getDayIndex() === 1,
        )->first();
        \assert($day instanceof TripDay);

        $titles = array_map(
            static fn (TripActivity $activity): string => $activity->getTitle(),
            [...$day->getActivities()],
        );
        self::assertContains('Altstadt erkunden', $titles);
        self::assertNotContains('Tag 1 Altstadt', $titles);
    }

    public function testDayAiCancelKeepsTripUnchanged(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-ai-cancel@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);
        $trip = $this->createTrip($entityManager, $user, $destination, true);

        $this->loginUser($user);
        $tripId = (string) $trip->getId();

        $page = $this->client->request('GET', '/trips/'.$tripId.'/itinerary');
        $proposeToken = $page
            ->filter('form[action$="/days/1/ai/propose"] input[name="_token"]')
            ->first()
            ->attr('value');
        \assert(is_string($proposeToken));

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/ai/propose', [
            '_token' => $proposeToken,
            'instruction' => 'Bitte anpassen.',
        ]);
        self::assertResponseRedirects();

        $cancelPage = $this->client->request('GET', '/trips/'.$tripId.'/itinerary');
        $cancelToken = $cancelPage
            ->filter('form[action$="/days/1/ai/cancel"] input[name="_token"]')
            ->first()
            ->attr('value');
        \assert(is_string($cancelToken));

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/ai/cancel', [
            '_token' => $cancelToken,
        ]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertStringContainsString('verworfen', (string) $this->client->getResponse()->getContent());

        $entityManager->clear();
        $managedTrip = $entityManager->find(Trip::class, (int) $trip->getId());
        \assert($managedTrip instanceof Trip);
        $day = $managedTrip->getDays()->filter(
            static fn (TripDay $candidate): bool => $candidate->getDayIndex() === 1,
        )->first();
        \assert($day instanceof TripDay);
        $first = [...$day->getActivities()][0] ?? null;
        self::assertInstanceOf(TripActivity::class, $first);
        self::assertSame('Tag 1 Altstadt', $first->getTitle());
    }

    public function testDaySearchReturnsPlacesWithCategories(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-search@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, true);
        $this->loginUser($user);

        $this->client->request('GET', '/trips/'.(string) $trip->getId().'/days/1/search', ['q' => 'Torre']);
        self::assertResponseIsSuccessful();

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        \assert(is_array($data));
        $items = $data['items'] ?? [];
        \assert(is_array($items));
        self::assertCount(1, $items);
        $item = $items[0] ?? null;
        \assert(is_array($item));
        self::assertSame('place', $item['type'] ?? null);
        self::assertSame('torre-de-belem', $item['ref'] ?? null);
        self::assertSame('sight', $item['category'] ?? null);
        self::assertIsArray($data['categories'] ?? null);
        self::assertContains('sight', $data['categories']);
    }

    public function testReorderAdjustsStartTimesSequentially(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-reorder@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, true);
        $tripId = (string) $trip->getId();

        $day = $trip->getDays()->filter(
            static fn (TripDay $candidate): bool => $candidate->getDayIndex() === 1,
        )->first();
        \assert($day instanceof TripDay);

        $first = [...$day->getActivities()][0] ?? null;
        \assert($first instanceof TripActivity);
        $second = new TripActivity($day, 'Zweiter Stop', 720, 60);
        $day->addActivity($second);
        $entityManager->persist($second);
        $entityManager->flush();

        $this->loginUser($user);

        $reorderToken = $this->csrfTokenFromForm(
            'GET',
            '/trips/'.$tripId.'/itinerary',
            'input.day-reorder-token',
        );

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/reorder', [
            '_token' => $reorderToken,
            'activityIds' => [(string) $second->getId(), (string) $first->getId()],
        ]);
        self::assertResponseIsSuccessful();

        $entityManager->clear();
        $managedTrip = $entityManager->find(Trip::class, (int) $tripId);
        \assert($managedTrip instanceof Trip);
        $managedDay = $managedTrip->getDays()->filter(
            static fn (TripDay $candidate): bool => $candidate->getDayIndex() === 1,
        )->first();
        \assert($managedDay instanceof TripDay);

        $byTitle = [];
        foreach ($managedDay->getActivities() as $managedActivity) {
            \assert($managedActivity instanceof TripActivity);
            $byTitle[$managedActivity->getTitle()] = $managedActivity;
        }

        self::assertCount(2, $byTitle);
        self::assertSame(720, $byTitle['Zweiter Stop']->getStartMinutes(), 'Erste Aktivität der Reihenfolge behält ihre Startzeit.');
        self::assertSame(780, $byTitle['Tag 1 Altstadt']->getStartMinutes(), 'Zweite Aktivität beginnt nach dem Ende der ersten.');
    }

    public function testReorderWithForeignIdsIsRejected(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-reorder-foreign@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, true);
        $tripId = (string) $trip->getId();
        $this->loginUser($user);

        $reorderToken = $this->csrfTokenFromForm(
            'GET',
            '/trips/'.$tripId.'/itinerary',
            'input.day-reorder-token',
        );

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/reorder', [
            '_token' => $reorderToken,
            'activityIds' => ['999999'],
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReorderWithoutCsrfTokenIsRejected(): void
    {
        $this->seedDestination();

        $user = $this->createUser('day-reorder-csrf@example.com');
        $entityManager = $this->entityManager();

        $destination = $entityManager->getRepository(Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof Destination);

        $trip = $this->createTrip($entityManager, $user, $destination, true);
        $tripId = (string) $trip->getId();

        $day = $trip->getDays()->filter(
            static fn (TripDay $candidate): bool => $candidate->getDayIndex() === 1,
        )->first();
        \assert($day instanceof TripDay);
        $activity = [...$day->getActivities()][0] ?? null;
        \assert($activity instanceof TripActivity);

        $this->loginUser($user);

        $this->client->request('POST', '/trips/'.$tripId.'/days/1/reorder', [
            'activityIds' => [(string) $activity->getId()],
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    private function createTrip(
        EntityManagerInterface $entityManager,
        User $owner,
        Destination $destination,
        bool $withDays,
        bool $owned = true,
    ): Trip {
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        if ($owned) {
            $trip->setUser($owner);
        }
        $trip->setDestination($destination);
        $trip->setCurrency('EUR');

        if ($withDays) {
            $day1 = new TripDay($trip, 1);
            $trip->addDay($day1);
            $day1Activity = new TripActivity($day1, 'Tag 1 Altstadt', 540, 90);
            $day1->addActivity($day1Activity);

            $day2 = new TripDay($trip, 2);
            $trip->addDay($day2);
            $day2Activity = new TripActivity($day2, 'Tag 2 Ausflug', 600, 120);
            $day2->addActivity($day2Activity);
        }

        $entityManager->persist($trip);
        $entityManager->flush();

        return $trip;
    }
}
