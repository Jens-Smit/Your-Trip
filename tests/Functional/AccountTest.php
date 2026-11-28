<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\UserRepository;

final class AccountTest extends FunctionalTestCase
{
    public function testRegistrationIssuesEmailVerificationAndVerifyWorks(): void
    {
        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Konto erstellen')->form();
        $form['registration_form[email]'] = 'verify@example.com';
        $form['registration_form[plainPassword][first]'] = 'SuperSicheresPasswort123';
        $form['registration_form[plainPassword][second]'] = 'SuperSicheresPasswort123';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');

        [$selector, $secret] = $this->extractTokenFromMail('verify@example.com', 'verify-email');

        $this->client->request('GET', "/verify-email/{$selector}/{$secret}");
        self::assertResponseRedirects('/login');

        $userRepository = self::getContainer()->get(UserRepository::class);
        \assert($userRepository instanceof UserRepository);
        $user = $userRepository->findByEmail('verify@example.com');

        self::assertNotNull($user);
        self::assertTrue($user->isVerified());

        // single use: second attempt fails
        $this->client->request('GET', "/verify-email/{$selector}/{$secret}");
        self::assertResponseStatusCodeSame(404);
    }

    public function testInvalidVerificationTokenIsNotFound(): void
    {
        $this->client->request('GET', '/verify-email/'.str_repeat('a', 32).'/'.str_repeat('b', 64));

        self::assertResponseStatusCodeSame(404);
    }

    public function testPasswordResetFlowWithSingleUseToken(): void
    {
        $user = $this->createUser('reset@example.com');

        $crawler = $this->client->request('GET', '/reset-password');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Reset-Link anfordern')->form();
        $form['form[email]'] = 'reset@example.com';
        $this->client->submit($form);

        // generic response, never disclosing account existence
        self::assertResponseRedirects('/login');

        [$selector, $secret] = $this->extractTokenFromMail('reset@example.com', 'reset-password');

        $crawler = $this->client->request('GET', "/reset-password/{$selector}/{$secret}");
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Passwort speichern')->form();
        $form['form[plainPassword][first]'] = 'NeuesSicheresPasswort456';
        $form['form[plainPassword][second]'] = 'NeuesSicheresPasswort456';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');

        $userRepository = self::getContainer()->get(UserRepository::class);
        \assert($userRepository instanceof UserRepository);
        $updated = $userRepository->findByEmail('reset@example.com');
        \assert($updated !== null);

        $hasher = self::getContainer()->get(\Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface::class);
        \assert($hasher instanceof \Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface);
        self::assertTrue($hasher->isPasswordValid($updated, 'NeuesSicheresPasswort456'));
        self::assertFalse($hasher->isPasswordValid($updated, 'SuperSicheresPasswort123'));

        // single use
        $this->client->request('GET', "/reset-password/{$selector}/{$secret}");
        self::assertResponseStatusCodeSame(404);

        unset($user);
    }

    public function testPasswordResetForUnknownEmailIsGeneric(): void
    {
        $crawler = $this->client->request('GET', '/reset-password');
        $form = $crawler->selectButton('Reset-Link anfordern')->form();
        $form['form[email]'] = 'unbekannt@example.com';
        $this->client->submit($form);

        self::assertResponseRedirects('/login');

        $this->client->followRedirect();
        self::assertStringContainsString('Sofern das Konto existiert', $this->client->getResponse()->getContent() ?: '');
    }

    public function testAccountExportContainsTrips(): void
    {
        $this->seedDestination();
        $user = $this->createUser('export@example.com');
        $this->loginUser($user);

        $entityManager = $this->entityManager();
        $destination = $entityManager->getRepository(\App\Entity\Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof \App\Entity\Destination);

        $trip = new \App\Entity\Trip('Meine Reise', 2, 0);
        $trip->setDestination($destination);
        $entityManager->persist($trip);

        $day = new \App\Entity\TripDay($trip, 1);
        $entityManager->persist($day);
        $trip->addDay($day);
        $entityManager->flush();

        $trip->setUser($user);
        $entityManager->flush();

        $this->client->request('GET', '/account/export');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        $data = json_decode($content, true);
        self::assertIsArray($data);
        $account = $data['account'] ?? null;
        self::assertIsArray($account);
        $trips = $data['trips'] ?? null;
        self::assertIsArray($trips);
        $firstTrip = $trips[0] ?? null;
        self::assertIsArray($firstTrip);
        self::assertSame('export@example.com', $account['email'] ?? null);
        self::assertSame('Meine Reise', $firstTrip['title'] ?? null);
    }

    public function testAccountDeletionRequiresPasswordAndRemovesPersonalData(): void
    {
        $this->seedDestination();
        $user = $this->createUser('delete-me@example.com');
        $this->loginUser($user);

        $entityManager = $this->entityManager();
        $destination = $entityManager->getRepository(\App\Entity\Destination::class)->findOneBy(['slug' => 'lissabon']);
        \assert($destination instanceof \App\Entity\Destination);

        $trip = new \App\Entity\Trip('Zu loeschende Reise', 2, 0);
        $trip->setDestination($destination);
        $trip->setUser($user);
        $entityManager->persist($trip);
        $entityManager->flush();

        // wrong password: no deletion
        $crawler = $this->client->request('GET', '/account/delete');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Konto endgültig löschen')->form();
        $formValues = $form->getValues();
        $formValues['password'] = 'FalschesPasswort123';
        $formValues['_token'] = $crawler->filter('input[name="_token"]')->first()->attr('value') ?? '';
        $this->client->request('POST', '/account/delete', $formValues);

        self::assertResponseRedirects('/account/delete');
        self::assertNotNull($entityManager->getRepository(\App\Entity\User::class)->find($user->getId()));

        // correct password: deletion
        $crawler = $this->client->request('GET', '/account/delete');
        $formValues['password'] = 'SuperSicheresPasswort123';
        $formValues['_token'] = $crawler->filter('input[name="_token"]')->first()->attr('value') ?? '';
        $this->client->request('POST', '/account/delete', $formValues);

        self::assertResponseRedirects();
        self::assertSame(0, $entityManager->getRepository(\App\Entity\User::class)->count(['email' => 'delete-me@example.com']));
        self::assertSame(0, $entityManager->getRepository(\App\Entity\Trip::class)->count(['user' => null]));
    }

    public function testAccountRequiresAuthentication(): void
    {
        $this->client->request('GET', '/account');

        self::assertResponseRedirects('/login');
    }

    /**
     * Extracts the selector and secret of the last matching token e-mail
     * (the secret is only contained in the message body, never in the DB).
     *
     * @return array{0: string, 1: string}
     */
    private function extractTokenFromMail(string $email, string $route): array
    {
        foreach (self::getMailerEvents() as $event) {
            $message = $event->getMessage();
            if (!$message instanceof \Symfony\Component\Mime\Email) {
                continue;
            }

            if ($message->getTo()[0]->getAddress() !== $email) {
                continue;
            }

            $body = (string) $message->getTextBody();
            $pattern = sprintf('~/%s/([0-9a-f]{32})/([0-9a-f]{64})~', preg_quote($route, '~'));

            if (preg_match($pattern, $body, $matches) === 1) {
                return [$matches[1], $matches[2]];
            }
        }

        self::fail('Keine passende Token-E-Mail gefunden.');
    }
}
