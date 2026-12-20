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

        // Idempotenz: ein zweiter Lauf ueberschreibt die bereits gesetzten
        // Fakten nicht und bleibt erfolgreich.
        $this->service->enrichDestination($destination);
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
     * On-demand-Destinationen aus dem Photon-Fallback (OSM) haben keine
     * GeoNames-ID und damit keinen P1566-Anker: die Q-ID wird per Name plus
     * Koordinaten-Proximitaet aufgeloest, Beschreibung und Tagline werden
     * gesetzt (haeufige Ursache dafuer, dass Berlin & Co. dauerhaft den
     * Platzhalter behalten haben).
     */
    public function testDestinationWithoutGeonamesIdIsResolvedByProximity(): void
    {
        $destination = TestDestinationFactory::destination('berlin');
        $destination->setName('Berlin');
        $destination->setCoordinates(52.5163, 13.3777);
        $destination->setTagline('Automatisch angelegtes Reiseziel');
        $destination->setDescription('Berlin ist ein automatisch aus offenen Geodaten (OpenStreetMap, Open Database License (ODbL)) angelegtes Reiseziel. Redaktionelle Beschreibungen folgen schrittweise.');
        $this->entityManager()->persist($destination);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q64'] = new \App\Wiki\Dto\WikidataFacts(
            'Q64',
            'Berlin',
            'Hauptstadt Deutschlands',
            'https://www.berlin.de/',
            'Berlin Reichstag.jpg',
            'Berlin',
            'Berlin',
        );
        FakeWikidataGateway::$qidByNameNear['berlin'] = 'Q64';
        FakeWikipediaGateway::$extracts['Berlin'] = 'Berlin ist die Hauptstadt und ein Land der Bundesrepublik Deutschland.';

        $result = $this->service->enrichDestination($destination);

        self::assertTrue($result['wikidata']);
        self::assertTrue($result['wikipedia']);
        self::assertSame('Q64', $destination->getWikidataId(), 'Q-ID bleibt dauerhaft an der Destination.');
        self::assertSame('https://www.berlin.de/', $destination->getWebsite());
        self::assertStringContainsString('Hauptstadt und ein Land', $destination->getDescription());
        self::assertStringContainsString('Hauptstadt und ein Land', $destination->getTagline(), 'Platzhalter-Tagline wird ersetzt.');
        self::assertNotNull($destination->getDescriptionDataSource());
        self::assertSame(DataSource::WIKIPEDIA, $destination->getDescriptionDataSource()->getKey());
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

    /**
     * Fallback, wenn OSM den wikidata-Tag nicht liefert (haeufige Ursache
     * dafuer, dass Places dauerhaft den Platzhalter behalten): die Q-ID wird
     * per Name plus Koordinaten-Proximitaet gesucht und dauerhaft an der
     * Entity gespeichert - alle Folge-Laeufe sind idempotent.
     */
    public function testPlaceWithoutOsmWikidataTagIsResolvedByProximity(): void
    {
        $destination = TestDestinationFactory::destination('berlin');
        $this->entityManager()->persist($destination);

        $place = new \App\Entity\Place(
            $destination,
            'brandenburger-tor',
            'Brandenburger Tor',
            'sight',
            'Aus OpenStreetMap importierter Ort (ODbL). Details bitte vor Ort prüfen.',
            52.5163,
            13.3777,
        );
        $place->setExternalId('node/777');
        self::assertNull($place->getWikidataId(), 'OSM-Tag fehlt: keine Q-ID.');
        $this->entityManager()->persist($place);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q8244'] = new \App\Wiki\Dto\WikidataFacts(
            'Q8244',
            'Brandenburger Tor',
            'Stadttor in Berlin',
            null,
            null,
            null,
            'Brandenburger Tor',
        );
        FakeWikidataGateway::$qidByNameNear['brandenburger tor'] = 'Q8244';
        FakeWikipediaGateway::$extracts['Brandenburger Tor'] = 'Das Brandenburger Tor ist ein Stadttor in Berlin.';

        $counts = $this->service->enrichItems($destination);

        self::assertSame(['places' => 1, 'activities' => 0], $counts);
        self::assertSame('Q8244', $place->getWikidataId(), 'Gefundene Q-ID bleibt dauerhaft an der Entity.');
        self::assertSame('Das Brandenburger Tor ist ein Stadttor in Berlin.', $place->getDescription());
        self::assertSame(DataSource::WIKIPEDIA, $place->getDescriptionSourceKey());
    }

    /**
     * Upgrade-Pfad: ein Item mit nur der Wikidata-Kurzbeschreibung (CC0)
     * wird beim naechsten Lauf auf den vollstaendigen Wikipedia-Extrakt
     * hochgezogen, statt dauerhaft auf der Kurzfassung stehen zu bleiben.
     */
    public function testWikidataSourcedItemIsUpgradedToWikipediaExtract(): void
    {
        $destination = TestDestinationFactory::destination('luebeck');
        $this->entityManager()->persist($destination);

        $place = new \App\Entity\Place(
            $destination,
            'niederegger',
            'Niederegger',
            'sight',
            'Schokoladenmanufaktur',
            53.8678,
            10.6869,
        );
        $place->setExternalId('node/888');
        $place->setWikidataId('Q1351');
        $place->setDescriptionSourceKey(DataSource::WIKIDATA);
        $this->entityManager()->persist($place);
        $this->entityManager()->flush();

        FakeWikidataGateway::$facts['Q1351'] = new \App\Wiki\Dto\WikidataFacts(
            'Q1351',
            'Niederegger',
            'Schokoladenmanufaktur',
            null,
            null,
            null,
            'Niederegger',
        );
        FakeWikipediaGateway::$extracts['Niederegger'] = 'Johann Georg Niederegger gruendete 1806 in Luebeck eine Marzipanmanufaktur.';

        $counts = $this->service->enrichItems($destination);

        self::assertSame(['places' => 1, 'activities' => 0], $counts);
        self::assertStringContainsString('Marzipanmanufaktur', $place->getDescription());
        self::assertSame(DataSource::WIKIPEDIA, $place->getDescriptionSourceKey());
    }
}
