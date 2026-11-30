<?php

namespace Tests;

use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;

/**
 * Truncated rather than rolled back: the browser's server answers from another
 * process, so it only sees rows the test has committed.
 */
abstract class BrowserTestCase extends TestCase
{
    use DatabaseTruncation;

    protected function afterTruncatingDatabase(): void
    {
        (new LookupSeeder)->run();
    }
}
