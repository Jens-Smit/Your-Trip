<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Activity;
use App\Tests\Support\TestDestinationFactory;

/**
 * Category filter on /activities: activities can be filtered by their
 * category (sports, water_sports, ...) additionally to free text and
 * destination.
 */
final class ActivityCategoryFilterTest extends FunctionalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);
        $entityManager->persist(new Activity($destination, 'Surfkurs', Activity::CATEGORY_WATER_SPORTS, 38.64, -9.24));
        $entityManager->persist(new Activity($destination, 'Stadtrundgang', Activity::CATEGORY_TOUR, 38.71, -9.14));
        $entityManager->persist(new Activity($destination, 'Tennisplatz', Activity::CATEGORY_SPORTS, 38.72, -9.15));
        $entityManager->flush();
    }

    public function testFilterByCategoryShowsOnlyMatchingActivities(): void
    {
        $this->client->request('GET', '/activities?category=water_sports');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Surfkurs', $content);
        self::assertStringNotContainsString('Stadtrundgang', $content);
        self::assertStringNotContainsString('Tennisplatz', $content);
    }

    public function testFilterByCategoryCombinedWithDestination(): void
    {
        $this->client->request('GET', '/activities?destination=lissabon&category=sports');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Tennisplatz', $content);
        self::assertStringNotContainsString('Surfkurs', $content);
    }

    public function testInvalidCategoryIsIgnored(): void
    {
        $this->client->request('GET', '/activities?category=nonexistent');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Surfkurs', $content);
        self::assertStringContainsString('Stadtrundgang', $content);
    }

    public function testCategoryDropdownListsOnlyUsedCategories(): void
    {
        $this->client->request('GET', '/activities');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('name="category"', $content);
        self::assertStringContainsString('<option value="water_sports"', $content);
        self::assertStringContainsString('<option value="sports"', $content);
        self::assertStringContainsString('<option value="tour"', $content);
        self::assertStringNotContainsString('<option value="theme_park"', $content, 'Ungenutzte Kategorien erscheinen nicht im Filter.');
    }

    public function testWithoutCategoryFilterAllActivitiesAreListed(): void
    {
        $this->client->request('GET', '/activities');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Surfkurs', $content);
        self::assertStringContainsString('Stadtrundgang', $content);
        self::assertStringContainsString('Tennisplatz', $content);
    }
}
