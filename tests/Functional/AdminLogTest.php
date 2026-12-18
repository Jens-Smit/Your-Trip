<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;

final class AdminLogTest extends FunctionalTestCase
{
    private string $logsDir;

    protected function setUp(): void
    {
        parent::setUp();

        $projectDir = self::getContainer()->getParameter('kernel.project_dir');
        self::assertIsString($projectDir);
        $this->logsDir = $projectDir . '/var/test-logs';
        if (!is_dir($this->logsDir)) {
            self::assertTrue(mkdir($this->logsDir, 0700, true));
        }
        $this->clearLogFiles();
    }

    protected function tearDown(): void
    {
        $this->clearLogFiles();
        if (is_dir($this->logsDir)) {
            rmdir($this->logsDir);
        }

        parent::tearDown();
    }

    public function testAnonymousUserIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/logs');

        self::assertResponseRedirects('/login');
    }

    public function testNonAdminUserIsDenied(): void
    {
        $this->loginUser($this->createUser('user@example.com'));

        $this->client->request('GET', '/admin/logs');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminSeesEscapedAndRedactedLogTail(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));
        self::assertNotFalse(file_put_contents(
            $this->logsDir . '/test.log',
            "[2026-01-01 12:00:00] app.ERROR: GeoNames-API nicht erreichbar password=\"test-secret\" <script>alert(1)</script>\n",
        ));

        $crawler = $this->client->request('GET', '/admin/logs');

        self::assertResponseIsSuccessful();
        $html = $crawler->html();
        self::assertStringContainsString('GeoNames-API nicht erreichbar', $html);
        self::assertStringContainsString('password=[redacted]', $html);
        self::assertStringNotContainsString('test-secret', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringContainsString('Admin-Logs', $html);
        self::assertStringContainsString(
            'no-store',
            (string) $this->client->getResponse()->headers->get('Cache-Control'),
        );
        self::assertSame('no-referrer', $this->client->getResponse()->headers->get('Referrer-Policy'));
    }

    public function testAdminGetsNoticeWhenLogFileIsMissing(): void
    {
        $this->loginUser($this->createAdmin('admin@example.com'));

        $crawler = $this->client->request('GET', '/admin/logs');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('keine lesbare Logdatei', $crawler->text());
    }

    private function createAdmin(string $email): User
    {
        $admin = $this->createUser($email);
        $admin->setRoles(['ROLE_ADMIN']);
        $repository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $repository->save($admin);

        return $admin;
    }

    private function clearLogFiles(): void
    {
        foreach (glob($this->logsDir . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
