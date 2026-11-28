<?php

declare(strict_types=1);

namespace App\Tests\Functional;

/**
 * AP-5: brute-force protection for login and registration.
 */
final class RateLimitTest extends FunctionalTestCase
{
    public function testSixthFailedLoginIsThrottled(): void
    {
        $this->createUser('login@example.com');

        for ($i = 0; $i < 5; ++$i) {
            $crawler = $this->client->request('GET', '/login');
            $form = $crawler->selectButton('Anmelden')->form();
            $form['_username'] = 'login@example.com';
            $form['_password'] = 'DefinitivFalschesPasswort'.$i;
            $this->client->submit($form);
        }

        $crawler = $this->client->request('GET', '/login');
        $form = $crawler->selectButton('Anmelden')->form();
        $form['_username'] = 'login@example.com';
        $form['_password'] = 'DefinitivFalschesPasswort6';
        $this->client->submit($form);
        $this->client->followRedirect();

        $errorText = $this->client->getCrawler()->filter('.flash-error')->text();
        self::assertTrue(
            str_contains(mb_strtolower($errorText), 'too many')
            || str_contains(mb_strtolower($errorText), 'zu viele'),
            sprintf('Expected throttling message, got: %s', $errorText),
        );
    }

    public function testSixthRegistrationAttemptIsRejected(): void
    {
        for ($i = 0; $i < 5; ++$i) {
            $crawler = $this->client->request('GET', '/register');
            $form = $crawler->selectButton('Konto erstellen')->form();
            $form['registration_form[email]'] = sprintf('limit%d@example.com', $i);
            $form['registration_form[plainPassword][first]'] = 'SuperSicheresPasswort123';
            $form['registration_form[plainPassword][second]'] = 'SuperSicheresPasswort123';
            $this->client->submit($form);
            self::assertResponseRedirects('/login');
        }

        $crawler = $this->client->request('GET', '/register');
        $form = $crawler->selectButton('Konto erstellen')->form();
        $form['registration_form[email]'] = 'limit6@example.com';
        $form['registration_form[plainPassword][first]'] = 'SuperSicheresPasswort123';
        $form['registration_form[plainPassword][second]'] = 'SuperSicheresPasswort123';
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(429);
    }
}
