<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;

final class AdminAnalyticsTest extends FunctionalTestCase
{
    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/analytics');

        self::assertResponseRedirects('/login');
    }

    public function testNonAdminUserIsDenied(): void
    {
        $this->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/admin/analytics');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminSeesEmptyAnalyticsDashboard(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/analytics');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('Analytics', $html);
        self::assertStringContainsString('Seitenaufrufe', $html);
        self::assertStringContainsString('Noch keine Daten erfasst.', $html);
    }

    public function testAdminCanSwitchPeriod(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/analytics', ['days' => 7]);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Zeitraum', $crawler->html());
    }

    public function testInvalidPeriodIsRejected(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $this->client->request('GET', '/admin/analytics', ['days' => 13]);

        self::assertResponseStatusCodeSame(400);
    }

    public function testStatsApiIsProtectedByStatsRole(): void
    {
        $this->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/analytics/stats/summary');

        self::assertResponseStatusCodeSame(403);
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager()->flush();

        return $admin;
    }
}
