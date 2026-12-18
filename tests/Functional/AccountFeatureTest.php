<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\UserRepository;
use App\Tests\Support\SpyMailer;

/**
 * AP-6: account features - verification, password reset, export, deletion.
 */
final class AccountFeatureTest extends FunctionalTestCase
{
    private const string PASSWORD = 'SuperSicheresPasswort123';

    private function spyMailer(): SpyMailer
    {
        $mailer = self::getContainer()->get(SpyMailer::class);
        \assert($mailer instanceof SpyMailer);

        return $mailer;
    }

    public function testRegistrationSendsVerificationEmailAndLinkVerifiesAccount(): void
    {
        $crawler = $this->client->request('GET', '/register');

        $form = $crawler->selectButton('Konto erstellen')->form();
        $form['registration_form[email]'] = 'verify-me@example.com';
        $form['registration_form[plainPassword][first]'] = self::PASSWORD;
        $form['registration_form[plainPassword][second]'] = self::PASSWORD;

        $this->client->submit($form);
        self::assertResponseRedirects('/login');

        $email = $this->spyMailer()->lastEmail();
        self::assertNotNull($email);
        $recipient = $email->getTo()[0] ?? null;
        self::assertNotNull($recipient);
        self::assertSame('verify-me@example.com', $recipient->getAddress());

        $body = (string) $email->getTextBody();
        self::assertStringContainsString('/account/verify/', $body);

        $verifyUrl = '';
        if (preg_match('~https?://\S+/account/verify/\S+~', $body, $matches) === 1) {
            $verifyUrl = (string) $matches[0];
        }
        self::assertNotSame('', $verifyUrl);

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        $user = $repository->findByEmail('verify-me@example.com');
        self::assertNotNull($user);
        self::assertFalse($user->isVerified());

        $this->client->request('GET', $verifyUrl);
        self::assertResponseRedirects('/login');

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        $user = $repository->findByEmail('verify-me@example.com');
        self::assertNotNull($user);
        self::assertTrue($user->isVerified());
    }

    public function testInvalidVerificationTokenShowsError(): void
    {
        $this->client->request('GET', '/account/verify/invalidtokenvalue');
        self::assertResponseRedirects('/login');
    }

    public function testPasswordResetFlowWithValidToken(): void
    {
        $this->createUser('reset@example.com');

        $crawler = $this->client->request('GET', '/forgot-password');
        $form = $crawler->selectButton('Passwort-Reset anfordern')->form();
        $form['form[email]'] = 'reset@example.com';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        $body = (string) $this->spyMailer()->lastEmail()?->getTextBody();
        self::assertStringContainsString('/reset-password/', $body);

        preg_match('~/reset-password/(\S+)~', $body, $matches);
        $token = $matches[1] ?? '';
        self::assertNotSame('', $token);

        $crawler = $this->client->request('GET', '/reset-password/'.$token);
        $form = $crawler->selectButton('Passwort setzen')->form();
        $form['form[plainPassword][first]'] = 'NeuesSicheresPasswort456';
        $form['form[plainPassword][second]'] = 'NeuesSicheresPasswort456';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/login');
        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Anmelden')->form();
        $form['_username'] = 'reset@example.com';
        $form['_password'] = 'NeuesSicheresPasswort456';
        $this->client->submit($form);
        self::assertResponseRedirects('/');
    }

    public function testPasswordResetWithUnknownEmailDoesNotDiscloseAccounts(): void
    {
        $crawler = $this->client->request('GET', '/forgot-password');
        $form = $crawler->selectButton('Passwort-Reset anfordern')->form();
        $form['form[email]'] = 'does-not-exist@example.com';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');
        self::assertSame([], $this->spyMailer()->sentEmails);
    }

    public function testPasswordResetWithInvalidTokenShowsError(): void
    {
        $crawler = $this->client->request('GET', '/reset-password/invalidtoken');
        $form = $crawler->selectButton('Passwort setzen')->form();
        $form['form[plainPassword][first]'] = 'NeuesSicheresPasswort456';
        $form['form[plainPassword][second]'] = 'NeuesSicheresPasswort456';
        $this->client->submit($form);

        $crawler = $this->client->getCrawler();
        self::assertStringContainsString('ungueltig oder abgelaufen', $crawler->filter('.flash-error')->text());
    }

    public function testExportReturnsUserDataAsJsonDownload(): void
    {
        $user = $this->createUser('export@example.com');
        $this->loginUser($user);

        $this->client->request('GET', '/account/export');

        self::assertResponseIsSuccessful();
        self::assertSame('application/json', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringContainsString('attachment', (string) $this->client->getResponse()->headers->get('Content-Disposition'));

        $data = json_decode((string) $this->client->getResponse()->getContent(), true);
        self::assertIsArray($data);
        $profile = $data['profile'] ?? null;
        self::assertIsArray($profile);
        self::assertSame('export@example.com', $profile['email'] ?? null);
        self::assertSame([], $data['trips'] ?? null);
    }

    public function testExportRequiresAuthentication(): void
    {
        $this->client->request('GET', '/account/export');

        self::assertResponseRedirects('/login');
    }

    public function testAccountDeletionWithWrongPasswordKeepsAccount(): void
    {
        $user = $this->createUser('delete-wrong@example.com');
        $this->loginUser($user);

        $crawler = $this->client->request('GET', '/account');
        $form = $crawler->selectButton('Konto endgültig löschen')->form();
        $form['password'] = 'FalschesPasswort999';
        $this->client->submit($form);

        self::assertResponseRedirects('/account');

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        self::assertNotNull($repository->findByEmail('delete-wrong@example.com'));
    }

    public function testAccountDeletionRemovesUserAndDependentTrips(): void
    {
        $this->seedDestination();
        $user = $this->createUser('delete-right@example.com');
        $this->loginUser($user);

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationQuery]'] = 'Lissabon';
        $this->client->submit($form);

        $location = (string) $this->client->getResponse()->headers->get('Location');
        $token = (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);

        $saveToken = $this->csrfTokenFromForm('GET', '/plan/'.$token);
        $this->client->request('POST', '/plan/'.$token.'/save', ['_token' => $saveToken]);

        $tripRepository = self::getContainer()->get(\App\Repository\TripRepository::class);
        \assert($tripRepository instanceof \App\Repository\TripRepository);
        $trips = $tripRepository->findBy(['user' => $user]);
        self::assertNotSame([], $trips);
        $tripId = $trips[0]->getId();
        self::assertNotNull($tripId);

        $crawler = $this->client->request('GET', '/account');
        $form = $crawler->selectButton('Konto endgültig löschen')->form();
        $form['password'] = self::PASSWORD;
        $this->client->submit($form);

        self::assertResponseRedirects('/');

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        self::assertNull($repository->findByEmail('delete-right@example.com'));
        self::assertNull($tripRepository->find($tripId));
    }
}
