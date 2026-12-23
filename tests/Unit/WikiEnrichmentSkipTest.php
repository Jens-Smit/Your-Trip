<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\DataSource;
use App\Entity\Destination;
use App\Tourism\TeaserFormatter;
use App\Repository\ActivityRepository;
use App\Repository\DataSourceRepository;
use App\Repository\PlaceRepository;
use App\Tests\Support\TestDestinationFactory;
use App\Wiki\Contract\WikipediaGatewayInterface;
use App\Wiki\Contract\WikidataGatewayInterface;
use App\Wiki\WikiEnrichmentService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class WikiEnrichmentSkipTest extends TestCase
{
    public function testCompleteFactsSkipRepeatedLookups(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setWikidataId('Q123');
        $destination->setWebsite('https://example.com/');
        $destination->setCommonsCategory('Lissabon');
        $destination->setImageFileTitle('Lissabon.jpg');

        $wikipedia = new DataSource(DataSource::WIKIPEDIA, 'Wikipedia', 'CC BY-SA 4.0', 'Wikipedia', 'https://de.wikipedia.org/');
        $destination->setDescription('Lissabon ist die Hauptstadt Portugals.');
        $destination->setDescriptionProvenance($wikipedia, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        $wikidata = $this->createMock(WikidataGatewayInterface::class);
        $wikidata->expects(self::never())->method(self::anything());

        $wikipediaGateway = $this->createMock(WikipediaGatewayInterface::class);
        $wikipediaGateway->expects(self::never())->method(self::anything());

        $service = new WikiEnrichmentService(
            $wikidata,
            $wikipediaGateway,
            $this->dataSourceRepository(),
            $this->placeRepository(),
            $this->activityRepository(),
            $this->createMock(EntityManagerInterface::class),
            new TeaserFormatter(),
            new NullLogger(),
            10,
        );

        $result = $service->enrichDestination($destination);

        self::assertSame(['wikidata' => false, 'wikipedia' => false], $result);
    }

    public function testMissingFactsStillTriggerLookup(): void
    {
        $destination = TestDestinationFactory::destination();
        $destination->setWikidataId('Q123');
        $destination->setWebsite('https://example.com/');
        $destination->setCommonsCategory('Lissabon');
        // P18-Bildtitel fehlt: Lookup muss laufen.

        $wikidata = $this->createMock(WikidataGatewayInterface::class);
        $wikidata->expects(self::once())->method('findFacts')->willReturn(new \App\Wiki\Dto\WikidataFacts(
            'Q123',
            null,
            null,
            null,
            null,
            null,
            null,
            null,
            null,
        ));

        $wikipediaGateway = $this->createMock(WikipediaGatewayInterface::class);

        $service = new WikiEnrichmentService(
            $wikidata,
            $wikipediaGateway,
            $this->dataSourceRepository(),
            $this->placeRepository(),
            $this->activityRepository(),
            $this->createMock(EntityManagerInterface::class),
            new TeaserFormatter(),
            new NullLogger(),
            10,
        );

        $result = $service->enrichDestination($destination);

        self::assertFalse($result['wikidata']);
    }

    private function dataSourceRepository(): DataSourceRepository
    {
        return new DataSourceRepository($this->managerRegistry());
    }

    private function placeRepository(): PlaceRepository
    {
        return new PlaceRepository($this->managerRegistry());
    }

    private function activityRepository(): ActivityRepository
    {
        return new ActivityRepository($this->managerRegistry());
    }

    private function managerRegistry(): ManagerRegistry&MockObject
    {
        return $this->createMock(ManagerRegistry::class);
    }
}
