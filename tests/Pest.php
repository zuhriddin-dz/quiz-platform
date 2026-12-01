<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * RefreshDatabase is suite-wide because every feature test touches the schema,
 * and the suite runs against SQLite in memory. withoutVite() stubs out @vite,
 * so the tests pass on a clean checkout with no front-end build.
 */
uses(TestCase::class, RefreshDatabase::class)->in('Feature');

beforeEach(function (): void {
    $this->withoutVite();
})->in('Feature');
