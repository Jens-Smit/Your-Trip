<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Affiliate\PartnerStatus;
use App\Entity\AffiliatePartner;
use App\Repository\AffiliateClickRepository;
use App\Repository\AffiliateOfferRepository;
use App\Repository\AffiliatePartnerRepository;

final class AdminAffiliateTest extends FunctionalTestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/affiliate');

        self::assertResponseRedirects('/login');
    }

    public function testNonAdminUserIsDenied(): void
    {
        $user = $this->createUser('user@example.com');
        $this->loginUser($user);

        $this->client->request('GET', '/admin/affiliate');

        self::assertResponseStatusCodeSame(403);
    }

    public function testManualPartnerLifecycleUntilActiveOfferRedirect(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $this->client->request('GET', '/admin/affiliate');
        self::assertResponseIsSuccessful();

        $partnerId = $this->createManualPartner();

        $this->transition($partnerId, 'registration_started');
        $this->transition($partnerId, 'pending_approval');
        $this->transition($partnerId, 'approved');
        $this->transition($partnerId, 'credentials_missing');
        $this->transition($partnerId, 'configured');
        $this->transition($partnerId, 'testing');

        $crawler = $this->client->request('GET', "/admin/affiliate/partner/{$partnerId}");
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('testing', $crawler->html());

        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/status", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/status'),
            'status' => 'active',
        ]);
        self::assertResponseRedirects();

        $partner = $this->partner($partnerId);
        // Aktivierung ohne bestätigten Testlink verweigert
        self::assertNotSame(PartnerStatus::Active, $partner->getStatus());

        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/test-link", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/test-link'),
            'manualTestUrl' => 'https://partner.example/hotel/123?aff=abc',
        ]);
        self::assertResponseRedirects();

        $partner = $this->partner($partnerId);
        self::assertSame('https://partner.example/hotel/123?aff=abc', $partner->getTestAffiliateUrl());
        self::assertNull($partner->getTestConfirmedAt());

        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/confirm-test", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/confirm-test'),
        ]);
        self::assertResponseRedirects();

        $this->transition($partnerId, 'active');

        $partner = $this->partner($partnerId);
        self::assertSame(PartnerStatus::Active, $partner->getStatus());
        self::assertTrue($partner->isOperational());

        $offerId = $this->createManualOffer($partnerId);

        $this->client->request('GET', '/out/affiliate/'.$offerId);

        self::assertResponseRedirects('https://partner.example/hotel/123?aff=abc');

        $clickRepository = self::getContainer()->get(AffiliateClickRepository::class);
        \assert($clickRepository instanceof AffiliateClickRepository);
        self::assertSame(1, $clickRepository->countForOffer($offerId));
    }

    public function testCredentialsAreEncryptedAtRestAndNeverReturned(): void
    {
        $this->loginUser($this->createAdmin('admin2@example.com'));

        $this->client->request('POST', '/admin/affiliate/partner/new', [
            '_token' => $this->csrfFromNewPartnerForm(),
            'catalogKey' => 'travelpayouts',
            'name' => '',
            'allowedHosts' => 'aviasales.example',
        ]);
        self::assertResponseRedirects();

        $partner = $this->partnerRepository()->findOneBy(['catalogKey' => 'travelpayouts']);
        self::assertNotNull($partner);
        \assert($partner instanceof AffiliatePartner);
        $partnerId = (int) $partner->getId();

        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/credentials", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/credentials'),
            'cred_marker' => '339296',
            'cred_trs' => '197987',
            'cred_api_token' => 'very-secret-token-xyz',
            'cred_test_url' => 'https://aviasales.example/search',
        ]);
        self::assertResponseRedirects();

        $partner = $this->partner($partnerId);
        self::assertSame('339296', $partner->getSettings()['marker'] ?? null);
        self::assertNotNull($partner->getSecrets());
        self::assertStringNotContainsString('very-secret-token-xyz', (string) $partner->getSecrets());
        self::assertTrue($partner->isCredentialsConfigured());

        $crawler = $this->client->request('GET', "/admin/affiliate/partner/{$partnerId}");
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('very-secret-token-xyz', $crawler->html());
        self::assertStringContainsString('gespeichert, verschluesselt', $crawler->html());
    }

    public function testOfferWithDisallowedHostIsRejected(): void
    {
        $this->loginUser($this->createAdmin('admin3@example.com'));

        $partnerId = $this->createManualPartner();
        $this->transition($partnerId, 'testing');

        $crawler = $this->client->request('POST', "/admin/affiliate/offer/new/{$partnerId}", [
            '_token' => $this->csrfFromOfferForm($partnerId),
            'title' => 'Ungueltiges Angebot',
            'category' => 'accommodation',
            'targetUrl' => 'https://evil.example/hotel/123',
            'manualAffiliateUrl' => '',
            'active' => '1',
        ]);

        self::assertStringContainsString('nicht freigegeben', $crawler->filter('.flash')->html());
        self::assertSame(0, $this->offerRepository()->count([]));
    }

    public function testPausedPartnerIsNotAdvertised(): void
    {
        $this->loginUser($this->createAdmin('admin4@example.com'));

        $partnerId = $this->createManualPartner();
        $this->transition($partnerId, 'registration_started');
        $this->transition($partnerId, 'pending_approval');
        $this->transition($partnerId, 'approved');
        $this->transition($partnerId, 'credentials_missing');
        $this->transition($partnerId, 'configured');
        $this->transition($partnerId, 'testing');

        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/test-link", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/test-link'),
            'manualTestUrl' => 'https://partner.example/hotel/1',
        ]);
        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/confirm-test", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/confirm-test'),
        ]);
        $this->transition($partnerId, 'active');

        $partner = $this->partner($partnerId);
        self::assertTrue($partner->isOperational());

        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/pause", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/pause'),
        ]);

        $partner = $this->partner($partnerId);
        self::assertSame(PartnerStatus::Paused, $partner->getStatus());
        self::assertFalse($partner->isOperational());

        $offerId = $this->createManualOfferWhenActive($partnerId);

        $this->client->request('GET', '/out/affiliate/'.$offerId);
        self::assertResponseStatusCodeSame(404);
    }


    public function testDuplicateOfferForSamePartnerAndTargetUrlIsRejected(): void
    {
        $this->loginUser($this->createAdmin('admin-dup@example.com'));
        $partnerId = $this->createManualPartner();

        $this->client->request('POST', "/admin/affiliate/offer/new/{$partnerId}", [
            '_token' => $this->csrfFromOfferForm($partnerId),
            'title' => 'Hotel Original',
            'category' => 'accommodation',
            'targetUrl' => 'https://partner.example/hotel/dup',
            'manualAffiliateUrl' => 'https://partner.example/hotel/dup?aff=abc',
            'active' => '1',
        ]);
        self::assertResponseRedirects();

        $this->client->request('POST', "/admin/affiliate/offer/new/{$partnerId}", [
            '_token' => $this->csrfFromOfferForm($partnerId),
            'title' => 'Hotel Dublette',
            'category' => 'accommodation',
            'targetUrl' => 'https://partner.example/hotel/dup',
            'manualAffiliateUrl' => 'https://partner.example/hotel/dup?aff=xyz',
            'active' => '1',
        ]);

        self::assertSame(1, $this->offerRepository()->count(['title' => 'Hotel Original']));
        self::assertSame(0, $this->offerRepository()->count(['title' => 'Hotel Dublette']));
    }

    private function createAdmin(string $email): \App\Entity\User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);

        $repository = self::getContainer()->get(\App\Repository\UserRepository::class);
        \assert($repository instanceof \App\Repository\UserRepository);
        $repository->save($admin);

        return $admin;
    }

    private function createManualPartner(): int
    {
        $this->client->request('POST', '/admin/affiliate/partner/new', [
            '_token' => $this->csrfFromNewPartnerForm(),
            'catalogKey' => '',
            'name' => 'Manuell Partner',
            'allowedHosts' => 'partner.example',
        ]);
        self::assertResponseRedirects();

        $partner = $this->partnerRepository()->findOneBy(['name' => 'Manuell Partner']);
        self::assertNotNull($partner);

        return (int) $partner->getId();
    }

    private function createManualOffer(int $partnerId): int
    {
        $this->client->request('POST', "/admin/affiliate/offer/new/{$partnerId}", [
            '_token' => $this->csrfFromOfferForm($partnerId),
            'title' => 'Hotel Beispiel',
            'category' => 'accommodation',
            'targetUrl' => 'https://partner.example/hotel/123',
            'manualAffiliateUrl' => 'https://partner.example/hotel/123?aff=abc',
            'subId' => 'yourtrip_offer_1',
            'active' => '1',
        ]);
        self::assertResponseRedirects();

        $offer = $this->offerRepository()->findOneBy(['title' => 'Hotel Beispiel']);
        self::assertNotNull($offer);

        return (int) $offer->getId();
    }

    private function createManualOfferWhenActive(int $partnerId): int
    {
        $this->client->request('POST', "/admin/affiliate/offer/new/{$partnerId}", [
            '_token' => $this->csrfFromOfferForm($partnerId),
            'title' => 'Hotel Pausiert',
            'category' => 'accommodation',
            'targetUrl' => 'https://partner.example/hotel/2',
            'manualAffiliateUrl' => 'https://partner.example/hotel/2?aff=abc',
            'active' => '1',
        ]);
        self::assertResponseRedirects();

        $offer = $this->offerRepository()->findOneBy(['title' => 'Hotel Pausiert']);
        self::assertNotNull($offer);

        return (int) $offer->getId();
    }

    private function transition(int $partnerId, string $status): void
    {
        $this->client->request('POST', "/admin/affiliate/partner/{$partnerId}/status", [
            '_token' => $this->csrfFromPartnerForm($partnerId, '/status'),
            'status' => $status,
        ]);
    }

    private function partner(int $id): AffiliatePartner
    {
        $partner = $this->partnerRepository()->find($id);
        \assert($partner instanceof AffiliatePartner);

        return $partner;
    }

    private function partnerRepository(): AffiliatePartnerRepository
    {
        $repository = self::getContainer()->get(AffiliatePartnerRepository::class);
        \assert($repository instanceof AffiliatePartnerRepository);

        return $repository;
    }

    private function offerRepository(): AffiliateOfferRepository
    {
        $repository = self::getContainer()->get(AffiliateOfferRepository::class);
        \assert($repository instanceof AffiliateOfferRepository);

        return $repository;
    }

    private function csrfFromPartnerForm(int $partnerId, string $actionSuffix): string
    {
        $crawler = $this->client->request('GET', "/admin/affiliate/partner/{$partnerId}");
        $value = $crawler->filter("form[action*=\"{$actionSuffix}\"] input[name=\"_token\"]")->first()->attr('value');
        \assert(is_string($value));

        return $value;
    }

    private function csrfFromNewPartnerForm(): string
    {
        $crawler = $this->client->request('GET', '/admin/affiliate/partner/new');
        $value = $crawler->filter('input[name="_token"]')->first()->attr('value');
        \assert(is_string($value));

        return $value;
    }

    private function csrfFromOfferForm(int $partnerId): string
    {
        $crawler = $this->client->request('GET', "/admin/affiliate/offer/new/{$partnerId}");
        $value = $crawler->filter('input[name="_token"]')->first()->attr('value');
        \assert(is_string($value));

        return $value;
    }
}
