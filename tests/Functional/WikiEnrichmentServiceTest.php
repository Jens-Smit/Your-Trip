<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\DataSource;
use App\Tests\Support\FakeWikidataGateway;
use App\Tests\Support\FakeWikipediaGateway;
use App\Tests\Support\TestDestinationFactory;
use App\Wiki\WikiEnrichmentService;

/**
 * Stufe 2 + 3: Wikidata als Faktenanker (GeoNames P1566 -> Q-ID, CC0) und
 * Wikipedia-Extrakte als Beschreibungstexte (CC BY-SA 4.0, Provenienz an der
 * Entity). Manuell gepflegte Datensaetze werden nie ueberschrieben.
 */
final class WikiEnrichmentServiceTest extends FunctionalTestCase
{
    private WikiEnrichmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        FakeWikidataGateway::reset();
        FakeWikipediaGateway::reset();

        $service = self::getContainer()->get(WikiEnrichmentService::class);
        \assert($service instanceof WikiEnrichmentService);
        $this->service = $service;
    }

    public function testDestinationGetsQidFactsAndWikipediaExtract(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setGeonamesId(28660);
        $destination->setTagline('Automatisch angelegtes Reiseziel');
        $destination->setDescription('Kiel ist ein automatisch aus offenen Geodaten angelegtes Reiseziel.');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeWikidataGateway::seed(28660, 'Q1707', 'Kiel', 'Category:Kiel', 'Kiel Floetenkiel.jpg', 'https://www.kiel.de/');
        FakeWikipediaGateway::$extracts['Kiel'] = 'Kiel ist die Landeshauptstadt von Schleswig-Holstein. Der Hafen prägt die Stadt.';

        $result = $this->service->enrichDestination($destination);

        self::assertTrue($result['wikidata']);
        self::assertTrue($result['wikipedia']);
        self::assertSame('Q1707', $destination->getWikidataId());
        self::assertSame('https://www.kiel.de/', $destination->getWebsite());
        self::assertSame('Category:Kiel', $destination->getCommonsCategory());
        self::assertSame('Kiel Floetenkiel.jpg', $destination->getImageFileTitle());
        self::assertStringContainsString('Landeshauptstadt', $destination->getDescription());
        self::assertStringContainsString('Landeshauptstadt', $destination->getTagline());
        self::assertNotNull($destination->getDescriptionDataSource());
        self::assertSame(DataSource::WIKIPEDIA, $destination->getDescriptionDataSource()->getKey());
        self::assertNotNull($destination->getDescriptionFetchedAt());

        // Idempotenz: ein zweiter Lauf ueberschreibt die bereits gesetzen
        // Fakten nicht und bleibt erfolgreich.
        $result2 = $this->service->enrichDestination($destination);
        self::assertIsArray($result2);
        self::assertSame('Q1707', $destination->getWikidataId());
    }

    public function testManualOverrideKeepsDescriptionAndTagline(): void
    {
        $destination = TestDestinationFactory::destination('kiel');
        $destination->setGeonamesId(28660);
        $destination->setTagline('Redaktionell gepflegt');
        $destination->setDescription('Eigene Beschreibung des Betreibers.');
        $destination->markManualOverride();
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeWikidataGateway::seed(28660, 'Q1707', 'Kiel');
        FakeWikipediaGateway::$extracts['Kiel'] = 'Kiel ist die Landeshauptstadt von Schleswig-Holstein.';

        $this->service->enrichDestination($destination);

        self::assertSame('Q1707', $destination->getWikidataId(), 'Fakten (CC0) werden gesetzt.');
        self::assertSame('Eigene Beschreibung des Betreibers.', $destination->getDescription());
        self::assertSame('Redaktionell gepflegt', $destination->getTagline());
    }

    public function testUnknownGeonamesIdIsANoOp(): void
    {
        $destination = TestDestinationFactory::destination('unbekannt');
        $destination->setGeonamesId(999999);
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        $result = $this->service->enrichDestination($destination);

        self::assertSame(['wikidata' => false, 'wikipedia' => false], $result);
        self::assertNull($destination->getWikidataId());
    }

    /**
     * Stufe 3 fuer Places/Activities: OSM-wikidata-Tag -> Wikipedia-Extrakt
     * (auf 500 Zeichen gekuerzt) bzw. Wikidata-Kurzbeschreibung als Fallback,
     * mit Provenienz-Schluessel fuer die CC BY-SA-Attribution.
     */
    public function testItemsWithWikidataTagGetExtracts(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $this->entityManager()->persist($destination);

        $place = new \App\Entity\Place(
            $destination,
            'holstentor',
            'Holstentor',
            'sight',
            'Aus OpenStreetMap importierter Ort (ODbL). Details bitte vor Ort prüfen.',
            53.8656,
            10.6846,
        );
        $place->setExternalId('node/123');
        $place->setWikidataId('Q1350');
        $this->entityManager()->persist($place);

        $activity = new \App\Entity\Activity($destination, 'Niederegger Fuehrung', 'tour', 53.86, 10.69, 'node/456');
        $activity->setWikidataId('Q1351');
        $this->entityManager()->persist($activity);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q1350'] = new \App\Wiki\Dto\WikidataFacts('Q1350', 'Holstentor', 'Stadttor in Lübeck', null, null, null, 'Holstentor');
        FakeWikidataGateway::$facts['Q1351'] = new \App\Wiki\Dto\WikidataFacts('Q1351', 'Niederegger', 'Schokoladenmanufaktur', null, null, null, null);
        FakeWikipediaGateway::$extracts['Holstentor'] = str_repeat('Das Holstentor ist das westliche Stadttor der Hansestadt Lübeck. ', 30);

        $counts = $this->service->enrichItems($destination);

        self::assertSame(['places' => 1, 'activities' => 1], $counts);
        self::assertStringContainsString('Stadttor der Hansestadt', $place->getDescription());
        self::assertLessThanOrEqual(500, mb_strlen($place->getDescription()), 'Place-Extrakt wird auf 500 Zeichen gekuerzt.');
        self::assertSame(DataSource::WIKIPEDIA, $place->getDescriptionSourceKey());
        self::assertSame('Schokoladenmanufaktur', $activity->getDescription());
        self::assertSame(DataSource::WIKIDATA, $activity->getDescriptionSourceKey());
    }
}
