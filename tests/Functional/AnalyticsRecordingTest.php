<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use Doctrine\DBAL\Connection;

/**
 * CI-Test der serverseitigen Analytics-Erfassung (AnalyticsBundle,
 * page_view_mode: server): oeffentliche Seiten werden erfasst, Admin-Pfade
 * sind ausgenommen und DNT/Sec-GPC-Anfragen werden respektiert.
 */
final class AnalyticsRecordingTest extends FunctionalTestCase
{
    public function testPublicPageViewIsRecordedServerSide(): void
    {
        $this->client->request('GET', '/legal');

        self::assertResponseIsSuccessful();
        self::assertSame(1, $this->pageViewCount(), 'Ein Aufruf von /legal muss als Seitenaufruf erfasst werden.');
        self::assertSame('/legal', $this->lastRecordedPath());
    }

    public function testAdminPathsAreExcludedFromRecording(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects('/login');
        self::assertSame(0, $this->pageViewCount(), 'Admin-Pfade duerfen nicht erfasst werden.');
    }

    public function testAnalyticsCollectPathsAreExcludedFromRecording(): void
    {
        $this->client->request('GET', '/analytics/stats/summary');

        self::assertSame(0, $this->pageViewCount(), 'Analytics-Pfade duerfen nicht erfasst werden.');
    }

    public function testGlobalPrivacyControlHeaderPreventsRecording(): void
    {
        $this->client->request('GET', '/legal', [], [], ['HTTP_SEC_GPC' => '1']);

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->pageViewCount(), 'Sec-GPC: 1 muss respektiert werden.');
    }

    public function testDoNotTrackHeaderPreventsRecording(): void
    {
        $this->client->request('GET', '/legal', [], [], ['HTTP_DNT' => '1']);

        self::assertResponseIsSuccessful();
        self::assertSame(0, $this->pageViewCount(), 'DNT: 1 muss respektiert werden.');
    }

    public function testAnalyticsDashboardCountsRecordedView(): void
    {
        $this->client->request('GET', '/legal');
        self::assertResponseIsSuccessful();

        $this->loginUser($this->createAdmin('admin@example.com'));
        $crawler = $this->client->request('GET', '/admin/analytics');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('Seitenaufrufe', $html);
        self::assertStringNotContainsString('Noch keine Daten erfasst.', $html);
        self::assertStringContainsString('height: 100%', $html, 'Der heutige Balken muss voll skaliert sein (mindestens ein Aufruf).');
    }

    private function pageViewCount(): int
    {
        return (int) $this->connection()->fetchOne(
            'SELECT COUNT(*) FROM jenssmit_page_view',
        );
    }

    private function lastRecordedPath(): ?string
    {
        $path = $this->connection()->fetchOne(
            'SELECT path FROM jenssmit_page_view ORDER BY created_at DESC, id DESC LIMIT 1',
        );

        return \is_string($path) ? $path : null;
    }

    private function connection(): Connection
    {
        $connection = $this->entityManager()->getConnection();
        \assert($connection instanceof Connection);

        return $connection;
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $this->entityManager()->flush();

        return $admin;
    }
}
