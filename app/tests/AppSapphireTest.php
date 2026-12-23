<?php

declare(strict_types=1);

namespace App\Tests;

use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Dev\SapphireTest;

/** Base class for tests that write files: isolates the asset store. */
abstract class AppSapphireTest extends SapphireTest
{
    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate(static::class);
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }
}
