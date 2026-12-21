<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Accommodation;
use App\Entity\DataSource;
use App\Repository\DestinationRepository;
use App\Repository\PlaceRepository;
use App\Tests\Support\TestDestinationFactory;

/**
 * P1: Daten-Coverage zaehlt pro publizierter Destination, welche echten
 * Providerdaten vorliegen (POI, Gastronomie, Unterkunft, Aktivitaet,
 * Wikipedia-Beschreibung, Bild) - die Grundlage fuer Admin und Metriken.
 */
final class DataCoverageTest extends FunctionalTestCase
{
    public function testCoverageCountersReflectSeededContent(): void
    {
        $entityManager = $this->entityManager();

        $full = TestDestinationFactory::destination('lissabon');
        $full->setCoordinates(38.72, -9.14);
        $full->setImage('https://commons.example/lissabon.jpg', 'Urheber', 'CC BY-SA 4.0');

        $wikipedia = new DataSource(DataSource::WIKIPEDIA, 'Wikipedia', 'CC BY-SA 4.0', 'Wikipedia', 'https://de.wikipedia.org/');
        $entityManager->persist($wikipedia);
        $full->setDescriptionProvenance($wikipedia, new \DateTimeImmutable('now', new \DateTimeZone('UTC')));

        $entityManager->persist($full);

        foreach (TestDestinationFactory::places($full) as $place) {
            $entityManager->persist($place);
        }

        $restaurant = new \App\Entity\Place($full, 'taberna', 'Taberna', 'restaurant', 'Kueche', 38.72, -9.14);
        $entityManager->persist($restaurant);

        foreach (TestDestinationFactory::activities($full) as $activity) {
            $entityManager->persist($activity);
        }

        $entityManager->persist(new Accommodation($full, 'Hotel Aurora', 'hotel', 38.72, -9.14, 'osm-n-77'));

        $empty = TestDestinationFactory::destination('wuestenort');
        $empty->setPublished(false);
        $entityManager->persist($empty);

        $entityManager->flush();

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $coverage = $repository->dataCoverage();

        self::assertSame(1, $coverage['total'], 'Nur die veroeffentlichte Destination zaehlt.');
        self::assertSame(1, $coverage['with_coordinates']);
        self::assertSame(1, $coverage['with_places']);
        self::assertSame(1, $coverage['with_gastronomy']);
        self::assertSame(1, $coverage['with_activities']);
        self::assertSame(1, $coverage['with_accommodations']);
        self::assertSame(1, $coverage['with_wikipedia_description']);
        self::assertSame(1, $coverage['with_image']);
    }

    public function testCoverageStaysZeroWithoutContent(): void
    {
        $entityManager = $this->entityManager();

        $destination = TestDestinationFactory::destination('leer-ort');
        $destination->setCoordinates(null, null);
        $entityManager->persist($destination);
        $entityManager->flush();

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);
        $coverage = $repository->dataCoverage();

        self::assertSame(1, $coverage['total']);
        self::assertSame(0, $coverage['with_coordinates']);
        self::assertSame(0, $coverage['with_places']);
        self::assertSame(0, $coverage['with_gastronomy']);
        self::assertSame(0, $coverage['with_activities']);
        self::assertSame(0, $coverage['with_accommodations']);
        self::assertSame(0, $coverage['with_wikipedia_description']);
        self::assertSame(0, $coverage['with_image']);
    }
}
