<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Affiliate\PartnerStatus;
use App\Entity\AffiliateOffer;
use App\Entity\AffiliatePartner;
use App\Repository\AffiliateClickRepository;
use Doctrine\ORM\EntityManagerInterface;

final class AffiliateControllerTest extends FunctionalTestCase
{
    public function testValidOfferRedirectsAndLogsClick(): void
    {
        [$offerId] = $this->seedOffers();

        $this->client->request('GET', '/out/affiliate/'.(string) $offerId);

        self::assertResponseRedirects('https://booking.com/hotel/lissabon');

        $clickRepository = self::getContainer()->get(AffiliateClickRepository::class);
        \assert($clickRepository instanceof AffiliateClickRepository);

        self::assertSame(1, $clickRepository->countForOffer($offerId));
    }

    public function testOfferWithDisallowedHostIsBlocked(): void
    {
        [, $badOfferId] = $this->seedOffers();

        $this->client->request('GET', '/out/affiliate/'.(string) $badOfferId);

        self::assertResponseStatusCodeSame(404);
    }

    public function testUnknownOfferIsNotFound(): void
    {
        $this->client->request('GET', '/out/affiliate/999999');

        self::assertResponseStatusCodeSame(404);
    }

    /** @return array{int, int} */
    private function seedOffers(): array
    {
        $entityManager = $this->entityManager();

        $partner = new AffiliatePartner('Beispiel Partner', ['booking.com']);
        $badPartner = new AffiliatePartner('Fehlerhafter Partner', ['booking.com']);

        $partner->setStatus(PartnerStatus::Active);
        $badPartner->setStatus(PartnerStatus::Active);

        $goodOffer = new AffiliateOffer($partner, 'Hotel Lissabon', 'accommodation', 'https://booking.com/hotel/lissabon');
        $badOffer = new AffiliateOffer($badPartner, 'Ungueltiges Angebot', 'accommodation', 'https://evil.example.com/track');

        $entityManager->persist($partner);
        $entityManager->persist($badPartner);
        $entityManager->persist($goodOffer);
        $entityManager->persist($badOffer);
        $entityManager->flush();

        $goodId = $goodOffer->getId();
        $badId = $badOffer->getId();
        \assert(is_int($goodId));
        \assert(is_int($badId));

        return [$goodId, $badId];
    }
}
