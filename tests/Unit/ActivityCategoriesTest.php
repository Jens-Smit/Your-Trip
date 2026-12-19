<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Tourism\ActivityCategories;
use PHPUnit\Framework\TestCase;

final class ActivityCategoriesTest extends TestCase
{
    public function testLabelsCoverAllConstants(): void
    {
        $labels = ActivityCategories::labels();

        self::assertSame('Tour', $labels[ActivityCategories::TOUR]);
        self::assertSame('Freizeitpark', $labels[ActivityCategories::THEME_PARK]);
        self::assertSame('Wassersport', $labels[ActivityCategories::WATER_SPORTS]);
        self::assertSame('Wandern', $labels[ActivityCategories::HIKING]);
        self::assertSame('Sport', $labels[ActivityCategories::SPORTS]);
        self::assertSame('Sonstiges', $labels[ActivityCategories::OTHER]);
    }

    public function testLabelFallsBackToRawCategory(): void
    {
        self::assertSame('unbekannt', ActivityCategories::label('unbekannt'));
    }

    public function testIsValidRejectsUnknownCategories(): void
    {
        self::assertTrue(ActivityCategories::isValid(ActivityCategories::SPORTS));
        self::assertTrue(ActivityCategories::isValid(ActivityCategories::WATER_SPORTS));
        self::assertFalse(ActivityCategories::isValid(''));
        self::assertFalse(ActivityCategories::isValid('nonexistent'));
    }

    public function testAllReturnsEveryCategory(): void
    {
        self::assertCount(6, ActivityCategories::all());
        self::assertContains(ActivityCategories::HIKING, ActivityCategories::all());
    }
}
