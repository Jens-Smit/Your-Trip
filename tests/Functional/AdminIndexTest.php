<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;

final class AdminIndexTest extends FunctionalTestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
    }

    public function testNonAdminUserIsDenied(): void
    {
        $this->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminSeesDashboardWithStatsAndQuickLinks(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('Admin-Übersicht', $html);
        self::assertStringContainsString('Nutzer (davon', $html);
        self::assertStringContainsString('Aktive Abos', $html);
        self::assertStringContainsString('Analytics-Dashboard', $html);
        self::assertStringContainsString('SaaS: Pakete', $html);
    }

    public function testAdminNavIsPresentOnAllAdminPages(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/comments');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Admin', $crawler->filter('.admin-nav-title')->text());
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager()->flush();

        return $admin;
    }
}
