<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * AP-11: SEO basics (meta/canonical/OG, robots.txt, sitemap, clean 404)
 * and privacy-friendly metrics report.
 */
final class SeoTest extends FunctionalTestCase
{
    public function testBaseTemplateContainsSeoMetaTags(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('name="description"', $content);
        self::assertStringContainsString('rel="canonical"', $content);
        self::assertStringContainsString('property="og:title"', $content);
        self::assertStringContainsString('property="og:description"', $content);
        self::assertStringContainsString('skip-link', $content, 'Skip-Link für Accessibility muss vorhanden sein.');
        self::assertStringContainsString('aria-label="Hauptnavigation"', $content);
        self::assertStringContainsString('lang="de"', $content);
    }

    public function testRobotsTxtIsServed(): void
    {
        $this->client->request('GET', '/robots.txt');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Disallow: /admin', $content);
        self::assertStringContainsString('Disallow: /plan/', $content);
        self::assertStringContainsString('Sitemap: /sitemap.xml', $content);
    }

    public function testSitemapListsPublicPagesAndPublishedDestinations(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/sitemap.xml');

        self::assertResponseIsSuccessful();
        self::assertStringStartsWith('application/xml', (string) $this->client->getResponse()->headers->get('Content-Type'));
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', $content);
        self::assertStringContainsString('/destinations/lissabon', $content);
        self::assertStringContainsString('/pricing', $content);
        self::assertStringNotContainsString('/plan/new', $content, 'Login-geschuetzte Seiten gehoeren nicht in die Sitemap.');
    }

    public function testNotFoundPageShowsClean404Template(): void
    {
        $this->client->request('GET', '/destinations/diese-destination-gibt-es-nicht');

        self::assertResponseStatusCodeSame(404);
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Seite nicht gefunden (404)', $content);
        self::assertStringContainsString('Anmelden', $content);
    }

    public function testMetricsReportPrintsAggregatedCounters(): void
    {
        $this->seedDestination();

        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);
        $command = $application->find('app:metrics:report');
        $tester = new CommandTester($command);
        $tester->execute([]);

        $display = $tester->getDisplay();
        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Konten gesamt', $display);
        self::assertStringContainsString('Planungssitzungen gesamt', $display);
        self::assertStringContainsString('Veroeffentlichte Destinationen', $display);
        self::assertStringContainsString('Affiliate-Klicks gesamt', $display);
        self::assertStringContainsString('keine personenbezogenen Daten', $display);
    }
}
