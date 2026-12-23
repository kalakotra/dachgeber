<?php

declare(strict_types=1);

namespace App\Tests;

use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Dev\FunctionalTest;

/** Functional-test counterpart of AppSapphireTest: isolates the asset store. */
abstract class AppFunctionalTest extends FunctionalTest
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
