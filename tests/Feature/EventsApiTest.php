<?php

use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

beforeEach(fn () => signIn());

function eventsCreate(string $name = 'Feira de Artesanato', string $startsOn = '2025-08-12', array $fields = []): array
{
    return created('/api/events/', ['name' => $name, 'starts_on' => $startsOn, ...$fields]);
}

describe('the events API', function () {
    it('answers an empty page on an empty table', function () {
        $this->getJson('/api/events/')
            ->assertJsonPath('events', [])
            ->assertJsonPath('pagination.total', 0);
    });

    it('reads back what was created', function () {
        $made = eventsCreate('Mostra de Artesanato', '2025-08-12', ['location' => 'Viana do Castelo']);

        $this->getJson("/api/events/{$made['id']}")
            ->assertJsonPath('name', 'Mostra de Artesanato')
            ->assertJsonPath('location', 'Viana do Castelo');
    });

    it('derives the year from the start date', function () {
        expect(eventsCreate(startsOn: '2023-05-01')['year'])->toBe('2023');
    });

    it('leaves the optional fields null', function () {
        $made = eventsCreate();

        expect($made['ends_on'])->toBeNull()->and($made['url'])->toBeNull();
    });

    it('lists the most recent first', function () {
        eventsCreate('Antiga', '2021-06-01');
        eventsCreate('Recente', '2025-06-01');
        eventsCreate('Intermédia', '2023-06-01');

        expect($this->getJson('/api/events/')->json('events.*.name'))->toBe(['Recente', 'Intermédia', 'Antiga']);
    });

    it('searches by name or location', function () {
        eventsCreate('Feira do Livro', '2025-01-01', ['location' => 'Porto']);
        eventsCreate('Mercado de Natal', '2025-12-01', ['location' => 'Braga']);

        expect($this->getJson('/api/events/?q=Livro')->json('events.*.name'))->toBe(['Feira do Livro'])
            ->and($this->getJson('/api/events/?q=Braga')->json('events.*.name'))->toBe(['Mercado de Natal']);
    });

    it('updates the event', function () {
        $made = eventsCreate('Nome antigo', '2025-01-01');

        $this->putJson("/api/events/{$made['id']}", ['name' => 'Nome novo', 'starts_on' => '2025-01-01'])
            ->assertOk()->assertJsonPath('name', 'Nome novo');
    });

    it('deletes it', function () {
        $made = eventsCreate();

        $this->deleteJson("/api/events/{$made['id']}")->assertOk();
        $this->getJson("/api/events/{$made['id']}")->assertNotFound();
    });

    it('answers 404 for an unknown id', function () {
        $this->getJson('/api/events/9999')->assertNotFound();
    });

    it('refuses missing required fields with 400', function () {
        $this->postJson('/api/events/', ['name' => 'Sem data'])->assertStatus(400);
        $this->postJson('/api/events/', ['starts_on' => '2025-01-01'])->assertStatus(400);
    });
});

describe('guards', function () {
    it('keeps reads public', function () {
        Auth::forgetGuards();

        $this->getJson('/api/events/')->assertOk();
    });

    it('requires a token to write', function () {
        Auth::forgetGuards();

        $this->postJson('/api/events/', ['name' => 'X', 'starts_on' => '2025-01-01'])->assertUnauthorized();
    });

    it('requires a token to delete', function () {
        $made = eventsCreate();
        Auth::forgetGuards();

        $this->deleteJson("/api/events/{$made['id']}")->assertUnauthorized();
    });
});

describe('the home page events', function () {
    beforeEach(fn () => $this->travelTo(Carbon::parse('2026-08-15 12:00', 'Europe/Lisbon')));

    it('is omitted when there are no events', function () {
        $this->get('/')->assertDontSee('id="events"', false)
            ->assertDontSee('Próximos eventos', false)->assertDontSee('Onde já estivemos', false);
    });

    it('shows upcoming events first, soonest first, then the past ones', function () {
        eventsCreate('Mostra de Inverno', '2026-01-10', ['location' => 'Ponte de Lima']);
        eventsCreate('Mercado de Natal', '2026-12-05');
        eventsCreate('Feira de Artesanato', '2026-08-07', ['ends_on' => '2026-08-23', 'location' => 'Viana do Castelo']);
        eventsCreate('Mostra de Setembro', '2026-09-01');
        $html = $this->get('/')->assertSee('Viana do Castelo')->assertSee('Ponte de Lima')->getContent();

        $order = array_map(fn ($text) => strpos($html, $text), [
            'Agenda', 'Próximos eventos', 'Feira de Artesanato', 'Mostra de Setembro', 'Mercado de Natal',
            'Onde já estivemos', 'Mostra de Inverno',
        ]);
        expect($order)->not->toContain(false)->and($order)->toBe(collect($order)->sort()->values()->all());
    });

    it('marks only the event under way as running', function () {
        eventsCreate('Feira de Artesanato', '2026-08-07', ['ends_on' => '2026-08-23']);
        eventsCreate('Mostra de Setembro', '2026-09-01');

        expect(substr_count($this->get('/')->getContent(), 'A decorrer'))->toBe(1);
    });

    it('keeps an event upcoming through its last day', function () {
        eventsCreate('Termina hoje', '2026-08-10', ['ends_on' => '2026-08-15']);
        eventsCreate('Só hoje', '2026-08-15');
        eventsCreate('Terminou ontem', '2026-08-01', ['ends_on' => '2026-08-14']);
        $html = $this->get('/')->getContent();
        $past = strpos($html, 'Onde já estivemos');

        expect(strpos($html, 'Termina hoje'))->toBeLessThan($past)
            ->and(strpos($html, 'Só hoje'))->toBeLessThan($past)
            ->and(strpos($html, 'Terminou ontem'))->toBeGreaterThan($past)
            ->and(substr_count($html, 'A decorrer'))->toBe(2);
    });

    it('shows only the upcoming block when nothing is past', function () {
        eventsCreate('Mercado de Natal', '2026-12-05');

        $this->get('/')->assertSee('Próximos eventos')->assertDontSee('Onde já estivemos');
    });

    it('shows only the past block when nothing is upcoming', function () {
        eventsCreate('Mostra de Inverno', '2026-01-10');

        $this->get('/')->assertSee('Onde já estivemos')->assertDontSee('Próximos eventos')->assertDontSee('A decorrer');
    });

    it('lists the last six past events, most recent first', function () {
        foreach (range(1, 7) as $month) {
            eventsCreate("Evento do mês {$month}", sprintf('2026-%02d-01', $month));
        }
        $html = $this->get('/')->assertDontSee('Evento do mês 1')->getContent();

        expect(strpos($html, 'Evento do mês 7'))->toBeLessThan(strpos($html, 'Evento do mês 2'));
    });

    it('sits between the range and the contacts', function () {
        makeProductType('Caixa');
        eventsCreate();
        $html = $this->get('/')->getContent();

        expect(strpos($html, 'O que sai da oficina'))->toBeLessThan(strpos($html, 'id="events"'))
            ->and(strpos($html, 'id="events"'))->toBeLessThan(strpos($html, 'id="contacts"'));
    });

    it('renders the event link when there is one', function () {
        eventsCreate(fields: ['url' => 'https://example.com/feira']);

        $this->get('/')->assertSee('https://example.com/feira', false);
    });
});

describe('eventDates', function () {
    it('spells a date range in Portuguese', function (array $args, string $expected) {
        expect(Format::eventDates(...$args))->toBe($expected);
    })->with([
        'a single day' => [['2025-08-12'], '12 de Agosto de 2025'],
        'a range within one month collapses' => [['2025-08-12', '2025-08-20'], '12 - 20 de Agosto de 2025'],
        'a range across months keeps both' => [['2025-07-28', '2025-08-03'], '28 de Julho - 3 de Agosto de 2025'],
        'a range across years keeps both years' => [['2024-12-28', '2025-01-03'], '28 de Dezembro de 2024 - 3 de Janeiro de 2025'],
        'the same start and end reads as one day' => [['2025-08-12', '2025-08-12'], '12 de Agosto de 2025'],
        // A bad date must not break the whole landing page.
        'an unparseable value falls back to the raw string' => [['not-a-date'], 'not-a-date'],
        'null is empty' => [[null], ''],
    ]);
});
