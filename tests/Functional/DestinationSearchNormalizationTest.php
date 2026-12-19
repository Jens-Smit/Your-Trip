<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Destination;
use App\Geo\Dto\CityRecord;
use App\Repository\DestinationRepository;
use App\Tests\Support\FakeGeoDataGateway;

/**
 * Verifies umlaut-tolerant destination search and consistent country
 * names: "Muenchen" finds "München", "DE" and "Deutschland" are treated
 * as the same country, and newly imported destinations always carry the
 * full country display name instead of the ISO code.
 */
final class DestinationSearchNormalizationTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FakeGeoDataGateway::reset();
    }

    public function testSearchFindsDestinationWithUmlautViaAsciiSpelling(): void
    {
        $this->persistDestination('muenchen', 'München', 'Deutschland');

        $this->client->request('GET', '/destinations?q=Muenchen');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('München', (string) $this->client->getResponse()->getContent());
    }

    public function testSearchFindsDestinationWithAsciiSpellingViaUmlaut(): void
    {
        $this->persistDestination('muenchen', 'Muenchen', 'Deutschland');

        $this->client->request('GET', '/destinations?q=München');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Muenchen', (string) $this->client->getResponse()->getContent());
    }

    public function testSearchFindsDestinationRegardlessOfUmlautSpelling(): void
    {
        $this->persistDestination('koeln', 'Köln', 'Deutschland');
        $this->persistDestination('luebeck', 'Lübeck', 'Deutschland');

        $this->client->request('GET', '/destinations?q=Koeln');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Köln', (string) $this->client->getResponse()->getContent());

        $this->client->request('GET', '/destinations?q=Luebeck');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Lübeck', (string) $this->client->getResponse()->getContent());
    }

    public function testCountryFilterAcceptsIsoCode(): void
    {
        $this->persistDestination('berlin', 'Berlin', 'Deutschland');
        $this->persistDestination('wien', 'Wien', 'Österreich');

        $this->client->request('GET', '/destinations?country=DE');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Berlin', $content);
        self::assertStringNotContainsString('Wien', $content);
    }

    public function testCountryFilterAcceptsFullName(): void
    {
        $this->persistDestination('berlin', 'Berlin', 'Deutschland');
        $this->persistDestination('wien', 'Wien', 'Österreich');

        $this->client->request('GET', '/destinations?country=Deutschland');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Berlin', $content);
        self::assertStringNotContainsString('Wien', $content);
    }

    public function testCountryDropdownShowsNormalizedNamesWithoutDuplicates(): void
    {
        $this->persistDestination('berlin', 'Berlin', 'Deutschland');
        $this->persistDestination('hamburg', 'Hamburg', 'DE');

        $this->client->request('GET', '/destinations');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();

        $matchCount = substr_count($content, '>Deutschland</option>');
        self::assertSame(1, $matchCount, 'Deutschland darf nur einmal im Länder-Dropdown erscheinen.');
        self::assertStringNotContainsString('>DE</option>', $content, 'ISO-Code darf nicht als Länderoption erscheinen.');
    }

    public function testNewlyImportedDestinationUsesFullCountryName(): void
    {
        FakeGeoDataGateway::addCity(new CityRecord(2867714, 'München', 'DE', 48.1374, 11.5755, 1472000, null));

        $this->client->request('GET', '/destinations?q=Muenchen');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Deutschland', $content);
        self::assertStringNotContainsString('(DE)', $content);

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $destination = $repository->findOneBySlug('munchen');
        self::assertNotNull($destination);
        self::assertSame('Deutschland', $destination->getCountry());
    }

    public function testDestinationIndexShowsActivityCountAndLink(): void
    {
        $this->seedDestination();

        $this->client->request('GET', '/destinations');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Aktivitäten', $content);
        self::assertStringContainsString('/activities?destination=lissabon', $content);
    }

    private function persistDestination(string $slug, string $name, string $country): Destination
    {
        $destination = new Destination($slug, $name, $country, 'Tagline', 'Beschreibung', 'Sommer', 3);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        return $destination;
    }
}
