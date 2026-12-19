<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Affiliate\PartnerStatus;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Entity\Trip;
use App\Entity\TripDay;
use App\Tests\Support\TestDestinationFactory;

/**
 * RI-10: transport-context offers (tickets) appear at the transport block
 * (itinerary) and the arrival hint (trip page) - only for advertised offers
 * of active partners, via the existing affiliate redirect.
 */
final class TransportOfferDisplayTest extends FunctionalTestCase
{
    public function testTransportOfferAppearsOnTripPageAndItinerary(): void
    {
        $trip = $this->seedTripWithTransportOffer(PartnerStatus::Active);
        $owner = $trip->getUser();
        self::assertNotNull($owner);
        $this->loginUser($owner);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Anreise & Tickets', $content);
        self::assertStringContainsString('Tickets und Verbindungen prüfen (Beispiel Partner)', $content);
        self::assertStringContainsString('Hamburg → Lissabon', $content);
        self::assertStringContainsString('rel="nofollow sponsored noopener"', $content);

        $this->client->request('GET', '/trips/'.(string) $trip->getId().'/itinerary');
        $itineraryContent = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Tickets und Verbindungen prüfen (Beispiel Partner)', $itineraryContent);
    }

    public function testPausedPartnerShowsNoTransportOffer(): void
    {
        $trip = $this->seedTripWithTransportOffer(PartnerStatus::Paused);
        $owner = $trip->getUser();
        self::assertNotNull($owner);
        $this->loginUser($owner);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('Anreise & Tickets', $content);
        self::assertStringNotContainsString('Tickets und Verbindungen prüfen', $content);
    }

    public function testOfferWithoutTransportContextIsIgnored(): void
    {
        $trip = $this->seedTripWithTransportOffer(PartnerStatus::Active, withContext: false);
        $owner = $trip->getUser();
        self::assertNotNull($owner);
        $this->loginUser($owner);

        $this->client->request('GET', '/trips/'.(string) $trip->getId());
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('Tickets und Verbindungen prüfen', $content);
    }

    private function seedTripWithTransportOffer(PartnerStatus $status, bool $withContext = true): Trip
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        $partner = new AffiliatePartner('Beispiel Partner', ['omio.com']);
        $partner->setStatus($status);
        $entityManager->persist($partner);

        $offer = new AffiliateOffer($partner, 'Busverbindung nach Lissabon', 'transfer', 'https://omio.com/search');
        $offer->setDestination($destination);
        if ($withContext) {
            $offer->setContext(AffiliateOffer::CONTEXT_TRANSPORT);
            $offer->setOriginName('Hamburg');
            $offer->setDestinationName('Lissabon');
            $offer->setContextDate(new \DateTimeImmutable('2026-07-15', new \DateTimeZone('UTC')));
        }
        $entityManager->persist($offer);
        $entityManager->flush();

        $owner = $this->createUser('ri10'.($status === PartnerStatus::Active ? 'a' : 'b').($withContext ? '' : 'c').'@example.com');
        $trip = new Trip('Reise nach Lissabon', 2, 0);
        $trip->setUser($owner);
        $trip->setDestination($destination);
        $trip->addDay(new TripDay($trip, 1));
        $entityManager->persist($trip);
        $entityManager->flush();

        return $trip;
    }
}
