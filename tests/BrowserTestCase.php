<?php

namespace Tests;

use Database\Seeders\LookupSeeder;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Event;

/**
 * Truncated rather than rolled back: the browser's server answers from another
 * process, so it only sees rows the test has committed.
 */
abstract class BrowserTestCase extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        // The plugin's server (amphp) sends a 204 without a length as chunked and
        // writes the closing "0\r\n\r\n" late. Chromium reads a 204 as having no
        // body, reuses the socket, and takes those bytes for the next response,
        // so the next request fails: on Linux, the storefront event's 204 broke
        // the lightbox's import. A length of zero keeps amphp from chunking.
        Event::listen(RequestHandled::class, function (RequestHandled $event) {
            if ($event->response->getStatusCode() === 204) {
                $event->response->headers->set('Content-Length', '0');
            }
        });
    }

    protected function afterTruncatingDatabase(): void
    {
        (new LookupSeeder)->run();
    }
}
