<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\UserRepository;

final class RegistrationTest extends FunctionalTestCase
{
    public function testRegistrationCreatesAccountAndRedirectsToLogin(): void
    {
        $crawler = $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Konto erstellen')->form();
        $form['registration_form[email]'] = 'neu@example.com';
        $form['registration_form[plainPassword][first]'] = 'SuperSicheresPasswort123';
        $form['registration_form[plainPassword][second]'] = 'SuperSicheresPasswort123';

        $this->client->submit($form);

        self::assertResponseRedirects('/login');

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);

        $user = $repository->findByEmail('neu@example.com');
        self::assertNotNull($user);
        self::assertNotSame('SuperSicheresPasswort123', $user->getPassword());
    }

    public function testWeakPasswordIsRejected(): void
    {
        $crawler = $this->client->request('GET', '/register');

        $form = $crawler->selectButton('Konto erstellen')->form();
        $form['registration_form[email]'] = 'schwach@example.com';
        $form['registration_form[plainPassword][first]'] = 'kurz';
        $form['registration_form[plainPassword][second]'] = 'kurz';

        $this->client->submit($form);

        self::assertResponseIsUnprocessable();
    }
}
