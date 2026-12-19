<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Affiliate\PartnerStatus;
use App\Entity\Accommodation;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Entity\Trip;
use App\Entity\TripDay;
use App\Entity\TripLodging;
use App\Tests\Support\TestDestinationFactory;

/**
 * RI-9: the lodging plan element carries an accommodation offer of an active
 * partner (advertising label, nofollow sponsored); paused partners are not
 * displayed. Nothing is invented: only stored offers appear.
 */
final class LodgingOfferDisplayTest extends FunctionalTestCase
{
    public function testLodgingShowsOfferOfActivePartnerOnTripPage(): void
    {
        [$trip] = $this->seedTripWithLodging(PartnerStatus::Active);
        $owner = $trip->getUser();
        self::assertNotNull($owner);
        $this->loginUser($owner);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('Unterkunft im Plan', $content);
        self::assertStringContainsString('Werbung / Partnerangebot', $content);
        self::assertStringContainsString('Unterkunft beim Partner prüfen (Beispiel Partner)', $content);
        self::assertStringContainsString('rel="nofollow sponsored noopener"', $content);
    }

    public function testPausedPartnerIsNotDisplayed(): void
    {
        [$trip] = $this->seedTripWithLodging(PartnerStatus::Paused);
        $owner = $trip->getUser();
        self::assertNotNull($owner);
        $this->loginUser($owner);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();

        self::assertStringContainsString('Unterkunft im Plan', $content);
        self::assertStringNotContainsString('Zum Partnerangebot', $content);
        self::assertStringNotContainsString('Unterkunft beim Partner prüfen', $content);
    }

    public function testWithoutLodgingNoOfferBlockAppears(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        $partner = new AffiliatePartner('Beispiel Partner', ['booking.com']);
        $partner->setStatus(PartnerStatus::Active);
        $entityManager->persist($partner);
        $offer = new AffiliateOffer($partner, 'Hotel Lissabon', 'accommodation', 'https://booking.com/hotel');
        $offer->setDestination($destination);
        $entityManager->persist($offer);
        $entityManager->flush();

        $owner = $this->createUser('ri9c@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);
        $trip->addDay(new TripDay($trip, 1));
        $entityManager->persist($trip);
        $entityManager->flush();
        $this->loginUser($owner);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('Werbung / Partnerangebot', $content);
        self::assertStringNotContainsString('Unterkunft beim Partner prüfen', $content);
    }

    /** @return array{0: Trip, 1: TripLodging} */
    private function seedTripWithLodging(PartnerStatus $status): array
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        $accommodation = new Accommodation($destination, 'Hotel Aurora', 'hotel', 38.72, -9.14, 'osm/way/9');
        $entityManager->persist($accommodation);

        $partner = new AffiliatePartner('Beispiel Partner', ['booking.com']);
        $partner->setStatus($status);
        $entityManager->persist($partner);
        $offer = new AffiliateOffer($partner, 'Hotel Lissabon', 'accommodation', 'https://booking.com/hotel');
        $offer->setDestination($destination);
        $entityManager->persist($offer);
        $entityManager->flush();

        $owner = $this->createUser('ri9'.($status === PartnerStatus::Active ? 'a' : 'b').'@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);
        $trip->addDay(new TripDay($trip, 1));
        $trip->addDay(new TripDay($trip, 2));
        $lodging = new TripLodging($trip, $accommodation, 1, 2);
        $trip->addLodging($lodging);
        $entityManager->persist($trip);
        $entityManager->flush();

        return [$trip, $lodging];
    }
}
