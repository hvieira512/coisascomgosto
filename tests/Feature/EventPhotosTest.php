<?php

use App\Models\Event;
use App\Support\Uploads;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * Photographs of an event: uploaded, ordered and removed in the dashboard,
 * shown as a row of thumbnails on its card on the home page.
 */

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-02 12:00', 'Europe/Lisbon')));

function eventPhotosEvent(string $name = 'Mercado de Natal', string $startsOn = '2025-12-06'): Event
{
    return Event::create(['name' => $name, 'starts_on' => $startsOn]);
}

function eventPhotosUpload(Event $event, string $name = 'feira.jpg'): array
{
    return test()->post("/api/events/{$event->id}/photos", ['file' => photo($name)])->assertCreated()->json();
}

function eventPhotosPath(string $url): string
{
    return config('uploads.root').$url;
}

describe('the API', function () {
    beforeEach(fn () => signIn());

    it('uploads a photograph into a folder of its own, after the others', function () {
        $event = eventPhotosEvent();

        $first = eventPhotosUpload($event);
        $second = eventPhotosUpload($event);

        expect($first['url'])->toStartWith('/'.Uploads::EVENTS.'/feira-')
            ->and(eventPhotosPath($first['url']))->toBeFile()
            ->and($second['position'])->toBeGreaterThan($first['position']);
        $this->getJson("/api/events/{$event->id}")->assertJsonPath('photos.*.id', [$first['id'], $second['id']]);
    });

    it('refuses what the pieces\' photographs refuse', function () {
        $event = eventPhotosEvent();

        $this->post("/api/events/{$event->id}/photos", [])->assertStatus(400);
        $this->post("/api/events/{$event->id}/photos", ['file' => photo('notas.txt')])
            ->assertStatus(400)->assertJsonPath('message', fn ($message) => str_starts_with($message, 'Formato não suportado'));
        $this->post('/api/events/9999/photos', ['file' => photo()])->assertNotFound();
    });

    it('puts them in the order given', function () {
        $event = eventPhotosEvent();
        $ids = collect(range(1, 3))->map(fn () => eventPhotosUpload($event)['id']);

        $this->putJson("/api/events/{$event->id}/photos/order", ['ids' => $ids->reverse()->values()])->assertOk();

        $this->getJson("/api/events/{$event->id}")->assertJsonPath('photos.*.id', $ids->reverse()->values()->all());
    });

    it('refuses an order that leaves one out or names another event\'s', function () {
        $event = eventPhotosEvent();
        $a = eventPhotosUpload($event)['id'];
        $b = eventPhotosUpload($event)['id'];
        $other = eventPhotosUpload(eventPhotosEvent('Feiras Novas'))['id'];

        $this->putJson("/api/events/{$event->id}/photos/order", ['ids' => [$a]])->assertStatus(400);
        $this->putJson("/api/events/{$event->id}/photos/order", ['ids' => [$a, $other]])->assertStatus(400);
        $this->putJson("/api/events/{$event->id}/photos/order", ['ids' => [$a, $a]])->assertStatus(400);
        $this->putJson("/api/events/{$event->id}/photos/order", ['ids' => "{$b},{$a}"])->assertStatus(400);
    });

    it('removes one from sight and keeps the file', function () {
        $event = eventPhotosEvent();
        $made = eventPhotosUpload($event);

        $this->deleteJson("/api/events/{$event->id}/photos/{$made['id']}")->assertOk();

        $this->getJson("/api/events/{$event->id}")->assertJsonPath('photos', []);
        expect(eventPhotosPath($made['url']))->toBeFile();
        $this->deleteJson("/api/events/{$event->id}/photos/{$made['id']}")->assertNotFound();
    });

    it('will not remove another event\'s photograph', function () {
        $made = eventPhotosUpload(eventPhotosEvent());

        $this->deleteJson('/api/events/'.eventPhotosEvent('Feiras Novas')->id."/photos/{$made['id']}")->assertNotFound();
    });
});

it('is for the owners only', function () {
    $event = eventPhotosEvent();

    $this->post("/api/events/{$event->id}/photos", ['file' => photo()])->assertUnauthorized();
    $this->putJson("/api/events/{$event->id}/photos/order", ['ids' => []])->assertUnauthorized();
    $this->deleteJson("/api/events/{$event->id}/photos/1")->assertUnauthorized();
});

describe('the sweep', function () {
    beforeEach(fn () => signIn());

    it('treats a removed photograph as in use until its row is purged', function () {
        $event = eventPhotosEvent();
        $made = eventPhotosUpload($event);
        touch(eventPhotosPath($made['url']), time() - 400 * 86400);
        $this->deleteJson("/api/events/{$event->id}/photos/{$made['id']}");

        $this->artisan('app:sweep', ['--days' => 30])->expectsOutputToContain('Rows purged: 0.')->assertSuccessful();
        expect(eventPhotosPath($made['url']))->toBeFile();

        $this->artisan('app:sweep', ['--days' => 0])->expectsOutputToContain('Rows purged: 1.')->assertSuccessful();
        expect(eventPhotosPath($made['url']))->not->toBeFile();
    });

    it('keeps the photographs of a deleted event for thirty days from the deletion', function () {
        $event = eventPhotosEvent();
        $made = eventPhotosUpload($event);
        touch(eventPhotosPath($made['url']), time() - 400 * 86400);
        $this->deleteJson("/api/events/{$event->id}")->assertOk();

        $this->artisan('app:sweep')->expectsOutputToContain('Files removed: 0.')->assertSuccessful();
        expect(DB::table('unreferenced_files')->pluck('url')->all())->toBe([$made['url']]);

        $this->travel(31)->days();
        $this->artisan('app:sweep')->expectsOutputToContain('Files removed: 1.')->assertSuccessful();
        expect(eventPhotosPath($made['url']))->not->toBeFile();
    });
});

describe('the home page', function () {
    function eventPhotosSection(): string
    {
        $html = test()->get('/')->assertOk()->getContent();
        $section = substr($html, strpos($html, 'id="events"'));

        return substr($section, 0, strpos($section, '</section>'));
    }

    it('draws an event without photographs exactly as before', function () {
        eventPhotosEvent();

        expect(eventPhotosSection())->not->toContain('event-photos')->not->toContain('photoswipe');
    });

    it('shows four thumbnails of a series, the rest as a count, alt from the name and year', function () {
        $older = eventPhotosEvent('XXIII Feira de Artesanato', '2025-08-08');
        $newer = eventPhotosEvent('XXIV Feira de Artesanato', '2026-08-07');
        foreach ([[$newer, 3], [$older, 3]] as [$event, $count]) {
            foreach (range(1, $count) as $position) {
                $event->photos()->create(['url' => "/static/img/events/{$event->id}-{$position}.jpg", 'position' => $position]);
            }
        }

        $section = eventPhotosSection();

        expect(substr_count($section, 'class="event-photo"'))->toBe(4)
            ->and($section)->toContain('+2')->toContain('e mais 2 fotografias')
            ->and($section)->toContain('alt="Feira de Artesanato, 2026"')
            ->and($section)->toContain('loading="lazy"')
            ->and($section)->toContain('width="64" height="64"')
            ->and($section)->toContain('/static/photoswipe/photoswipe.css');

        // Every one of the series' photographs goes to the lightbox, newest edition first.
        preg_match("/data-event-photos='([^']+)'/", $section, $match);
        $photos = json_decode(html_entity_decode($match[1]), true);
        expect(array_column($photos, 'url'))->toBe([
            "/static/img/events/{$newer->id}-1.jpg", "/static/img/events/{$newer->id}-2.jpg", "/static/img/events/{$newer->id}-3.jpg",
            "/static/img/events/{$older->id}-1.jpg", "/static/img/events/{$older->id}-2.jpg", "/static/img/events/{$older->id}-3.jpg",
        ])->and($photos[5]['alt'])->toBe('Feira de Artesanato, 2025');
    });

    it('leaves a removed photograph out', function () {
        $event = eventPhotosEvent();
        $event->photos()->create(['url' => '/static/img/events/gone.jpg'])->delete();

        expect(eventPhotosSection())->not->toContain('event-photos');
    });
});
