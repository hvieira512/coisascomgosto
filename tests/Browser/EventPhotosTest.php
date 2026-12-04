<?php

use App\Models\Event;
use Illuminate\Support\Carbon;

/*
 * An event's photographs: added, ordered and removed in its dialog, and on the
 * home page a row of thumbnails that opens the lightbox on the one tapped.
 */

function eventPhotosFile(string $name): string
{
    $path = sys_get_temp_dir().'/ccg-event-'.$name;
    file_put_contents($path, photo($name)->getContent());

    return $path;
}

const EVENT_PHOTOS_TILES = "document.querySelectorAll('#ef-photos .photo-slot.is-filled').length";

describe('the dialog', function () {
    beforeEach(fn () => signIn());

    it('adds, moves and removes photographs, each saved at once', function () {
        $event = created('/api/events/', ['name' => 'Mercado de Natal', 'starts_on' => '2027-12-01']);
        $photos = fn () => $this->getJson("/api/events/{$event['id']}")->json('photos.*.url');

        $page = visit('/dashboard/events')->resize(390, 844);
        waitUntil($page, "document.querySelector('#event-rows tr[data-event-id]') !== null");
        $page->click('#event-rows tr[data-event-id] .dash-row-name');
        waitUntil($page, "document.querySelector('#ef-photos .photo-slot') !== null");

        // The in-process server parses multipart bodies with mb_ltrim(), which
        // turns a JPEG's non-UTF-8 bytes into "?" under the default encoding.
        $encoding = mb_internal_encoding();
        mb_internal_encoding('8bit');
        try {
            $page->attach('#ef-photos input[type="file"]', eventPhotosFile('primeira.jpg'));
            waitUntil($page, EVENT_PHOTOS_TILES.' === 1');
            $page->attach('#ef-photos input[type="file"]', eventPhotosFile('segunda.jpg'));
            waitUntil($page, EVENT_PHOTOS_TILES.' === 2');
        } finally {
            mb_internal_encoding($encoding);
        }
        [$first, $second] = $photos();
        expect($first)->toContain('primeira')->and($second)->toContain('segunda');

        $page->click('#ef-photos [data-photo-move="1"]');
        waitUntil($page, "!document.querySelector('#ef-photos').classList.contains('is-busy')");
        expect($photos())->toBe([$second, $first]);

        $page->click('#ef-photos [data-photo-remove="0"]');
        waitUntil($page, EVENT_PHOTOS_TILES.' === 1');
        expect($photos())->toBe([$first])
            ->and($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
        $page->assertNoJavaScriptErrors();
    });
});

describe('the home page', function () {
    beforeEach(function () {
        $this->travelTo(Carbon::parse('2026-12-02 12:00', 'Europe/Lisbon'));
        $urls = collect(glob(public_path('static/img/products/*.jpg')))->take(6)
            ->map(fn ($path) => '/static/img/products/'.basename($path));

        foreach ([2025, 2026] as $year) {
            Event::create(['name' => "Feira de Artesanato {$year}", 'starts_on' => "{$year}-08-07"]);
        }
        $romaria = Event::create(['name' => 'XXIV Romaria', 'starts_on' => '2026-08-07']);
        Event::create(['name' => 'XXIII Romaria', 'starts_on' => '2025-08-07']);
        $urls->each(fn ($url, $position) => $romaria->photos()->create(['url' => $url, 'position' => $position]));
        $this->urls = $urls->all();
    });

    it('opens the lightbox on the photograph tapped, with every photograph', function () {
        $page = visit('/#events')->resize(390, 844);

        $page->assertCount('.events-featured .event-photo', 5)
            ->assertSeeIn('.events-featured .event-photo-more', '+1')
            ->assertCount('.event-card .event-photo', 0);

        // On a phone the first photograph is the card on top, in the middle of the hand.
        $page->click('.events-featured .event-photos li:nth-child(1) .event-photo');
        waitUntil($page, "document.querySelector('.pswp--open') !== null");
        waitUntil($page, "document.querySelector('.pswp__counter')?.textContent.replace(/\\s/g, '') === '1/6'");
        waitUntil($page, "document.querySelector('.pswp__item:not([aria-hidden=\"true\"]) img.pswp__img')?.getAttribute('src') === '{$this->urls[0]}'");
        $page->assertNoJavaScriptErrors();
    });

    // It used to download every photograph of the event to measure it before opening.
    it('opens on the stored sizes, loading only the photograph tapped and its neighbours', function () {
        $event = Event::create(['name' => 'XXV Romaria', 'starts_on' => '2026-08-20']);
        $urls = collect(glob(public_path('static/img/products/seed/*.jpg')))->take(10)
            ->map(fn ($path) => '/static/img/products/seed/'.basename($path))->values();
        $urls->each(fn ($url, $position) => $event->photos()->create(['url' => $url, 'position' => $position, 'width' => 1000, 'height' => 1000]));
        $page = visit('/#events')->resize(390, 844);

        $page->click('.events-featured .tab-pane.active li:nth-child(1) .event-photo');
        waitUntil($page, "document.querySelector('.pswp__counter')?.textContent.replace(/\\s/g, '') === '1/10'");
        $page->wait(1);

        // On the page: the five in the hand. Then the next two, already among them, and the one before: the last, as the viewer loops.
        $loaded = $page->script("performance.getEntriesByType('resource').map((entry) => new URL(entry.name).pathname)");
        expect(array_values(array_intersect($urls->all(), $loaded)))->toBe([...$urls->take(5), $urls->last()]);
        $page->assertNoJavaScriptErrors();
    });

    // A phone's Back is the way out of a full-screen photograph; it used to leave the shop.
    it('closes on Back and stays on the page', function () {
        $page = visit('/#events')->resize(390, 844);
        $page->click('.events-featured .event-photos li:nth-child(1) .event-photo');
        waitUntil($page, "document.querySelector('.pswp--open') !== null");

        $page->script('history.back()');
        waitUntil($page, "document.querySelector('.pswp') === null");

        $page->assertPresent('#events')->assertNoJavaScriptErrors();
        expect($page->script('location.pathname'))->toBe('/');
    });

    it('keeps the years on one line on a phone, fading only the edge with more past it', function () {
        foreach (range(2016, 2024) as $year) {
            Event::create(['name' => 'Romaria', 'starts_on' => "{$year}-08-07"]);
        }
        $page = visit('/#events')->resize(390, 844);
        $row = '.events-featured .event-years';

        expect($page->script("document.querySelector('{$row}').scrollWidth > document.querySelector('{$row}').clientWidth"))->toBeTrue();
        waitUntil($page, "document.querySelector('.events-featured .event-years-scroll').dataset.more === 'end'");

        $page->script("document.querySelector('{$row}').scrollLeft = 1e4");
        waitUntil($page, "document.querySelector('.events-featured .event-years-scroll').dataset.more === 'start'");
        $page->assertNoJavaScriptErrors();
    });

    it('fits a phone', function (int $width) {
        $page = visit('/#events')->resize($width, 844);

        expect($page->script('document.documentElement.scrollWidth > window.innerWidth'))->toBeFalse();
    })->with([320, 390]);

    it('shows a year\'s photographs when its year is tapped, and only those in the lightbox', function () {
        $older = Event::where('name', 'XXIII Romaria')->first();
        $older->photos()->create(['url' => $this->urls[5], 'position' => 1]);
        $year = ".events-featured [aria-controls=\"event-photos-{$older->id}\"]";
        $page = visit('/#events')->resize(390, 844);

        $page->assertCount('.events-featured .tab-pane.active .event-photo', 5)
            ->assertAttribute($year, 'aria-selected', 'false');
        $page->click($year);

        $page->assertCount('.events-featured .tab-pane.active .event-photo', 1)
            ->assertAttribute($year, 'aria-selected', 'true');
        $page->click('.events-featured .tab-pane.active .event-photo');
        waitUntil($page, "document.querySelector('.pswp__counter')?.textContent.replace(/\\s/g, '') === '1/1'");
        $page->assertNoJavaScriptErrors();
    });
});
