<?php

use App\Models\Event;
use Illuminate\Support\Carbon;

/*
 * The landing page's events: one record of every event, newest first. The
 * editions of a recurring one are a single entry with their years, and the
 * one with the most editions leads in its own card.
 */

beforeEach(fn () => $this->travelTo(Carbon::parse('2026-12-02 12:00', 'Europe/Lisbon')));

function homeEvent(string $name, string $startsOn, ?string $endsOn = null, array $fields = []): Event
{
    return Event::create(['name' => $name, 'starts_on' => $startsOn, 'ends_on' => $endsOn, ...$fields]);
}

/** The Romaria every August from 2016 to 2026, bar 2020. */
function homeRomaria(): void
{
    $numerals = [2016 => 'XIV', 2017 => 'XV', 2018 => 'XVI', 2019 => 'XVII', 2021 => 'XIX', 2022 => 'XX',
        2023 => 'XXI', 2024 => 'XXII', 2025 => 'XXIII', 2026 => 'XXIV'];
    foreach ($numerals as $year => $numeral) {
        homeEvent("{$numeral} Exposição/Feira de Artesanato da Romaria d'Agonia", "{$year}-08-07", "{$year}-08-23",
            ['location' => 'Jardim Público, Viana do Castelo']);
    }
}

describe('a series of editions', function () {
    it('drops a leading Roman numeral from the name, and only that', function (string $name, string $series) {
        expect((new Event(['name' => $name]))->seriesName())->toBe($series);
    })->with([
        'an edition number' => ["XXIV Exposição/Feira de Artesanato da Romaria d'Agonia", "Exposição/Feira de Artesanato da Romaria d'Agonia"],
        'the first edition' => ['I Mostra de Artesanato', 'Mostra de Artesanato'],
        'a word that starts like a numeral' => ['Mercado de Natal', 'Mercado de Natal'],
        'another' => ['Vila Nova de Cerveira', 'Vila Nova de Cerveira'],
        'an abbreviation' => ['D. Maria em Festa', 'D. Maria em Festa'],
    ]);

    it('gathers the editions of one event, newest first', function () {
        homeEvent('XXIII Exposição/Feira', '2025-08-08');
        homeEvent('XXIV Exposição/Feira', '2026-08-07');
        homeEvent('Mercado de Natal', '2025-12-02');

        $series = Event::series();

        expect($series)->toHaveCount(2)
            ->and($series[0]->pluck('name')->all())->toBe(['XXIV Exposição/Feira', 'XXIII Exposição/Feira'])
            ->and($series[1]->pluck('name')->all())->toBe(['Mercado de Natal']);
    });

    it('keeps events with different names apart', function () {
        homeEvent('Mercado de Artesanato de Vila Nova de Cerveira', '2021-07-17');
        homeEvent('Feira de Artesanato de Vila Nova de Cerveira', '2026-07-18');

        expect(Event::series())->toHaveCount(2);
    });

    it('orders the series by their newest edition', function () {
        homeEvent('Feiras Novas', '2017-09-08');
        homeEvent('Mercado de Natal', '2016-12-03');
        homeEvent('Feiras Novas', '2024-09-06');
        homeEvent('Mercado de Natal', '2026-12-07');
        homeEvent('Mostra de Arcos', '2023-05-20');

        expect(Event::series()->map(fn ($editions) => $editions->first()->name)->all())
            ->toBe(['Mercado de Natal', 'Feiras Novas', 'Mostra de Arcos']);
    });
});

describe('an event', function () {
    it('lives in the town after the last comma of its location', function (?string $location, ?string $town) {
        expect((new Event(['location' => $location]))->town())->toBe($town);
    })->with([
        'a place in a town' => ['Jardim Público, Viana do Castelo', 'Viana do Castelo'],
        'a town alone' => ['Melgaço', 'Melgaço'],
        'no location' => [null, null],
    ]);

    it('shows its location on the home page as the owners wrote it', function () {
        homeEvent('Mercado de Natal', '2025-12-05', null, ['location' => 'Viana, Coração de Natal']);

        $this->get('/')->assertSee('<p class="event-place mb-0">Viana, Coração de Natal</p>', false);
    });

    it('is tagged by how far it is from the shop\'s day', function (string $starts, ?string $ends, ?string $tag) {
        expect(homeEvent('Mercado de Natal', $starts, $ends)->tag('2026-12-02'))->toBe($tag);
    })->with([
        'in five days' => ['2026-12-07', '2026-12-24', 'daqui a 5 dias'],
        'tomorrow' => ['2026-12-03', null, 'amanhã'],
        'running' => ['2026-11-28', '2026-12-24', 'a decorrer · até 24 dez'],
        'only today' => ['2026-12-02', null, 'hoje'],
        'its last day' => ['2026-11-28', '2026-12-02', 'a decorrer · último dia'],
        'over' => ['2026-11-01', '2026-12-01', null],
    ]);
});

describe('the home page events', function () {
    it('is omitted when there are no events', function () {
        $this->get('/')->assertDontSee('id="events"', false)->assertDontSee('Por onde andamos');
    });

    it('shows a single event as one card under the one heading', function () {
        homeEvent("XXIV Exposição/Feira de Artesanato da Romaria d'Agonia", '2026-08-07', '2026-08-23',
            ['location' => 'Jardim Público, Viana do Castelo']);
        $html = $this->get('/')->assertSee('Por onde andamos')->assertSee('Onde levámos as peças em 2026.')
            ->assertSee("Exposição/Feira de Artesanato da Romaria d'Agonia")->assertSee('ago 2026')->getContent();

        $section = substr($html, strpos($html, 'id="events"'));
        $section = substr($section, 0, strpos($section, '</section>'));

        expect(substr_count($section, '<h2'))->toBe(1)
            ->and($section)->toContain('class="card h-100 event-card"')
            ->and($html)->not->toContain('events-featured')
            ->and($html)->not->toContain('<details class="events-more"');
    });

    it('leads with the tradition, only the years it happened', function () {
        homeRomaria();
        homeEvent('Mercado de Natal', '2025-11-29', '2025-12-24', ['location' => 'Praça da República, Viana do Castelo']);
        homeEvent('Mercado de Natal', '2026-12-07', '2026-12-24', ['location' => 'Praça da República, Viana do Castelo']);
        $html = $this->get('/')->getContent();
        $featured = substr($html, strpos($html, 'events-featured'));
        $featured = substr($featured, 0, strpos($featured, '</article>'));

        expect($featured)->toContain(e("Exposição/Feira de Artesanato da Romaria d'Agonia"))
            ->toContain('Em agosto, desde 2016')
            ->toContain('edições, desde 2016')
            ->not->toContain('falhámos')->not->toContain('>2020<')
            ->and(substr_count($featured, 'class="event-year'))->toBe(10)
            ->and($html)->toContain('Onde levámos as peças: 12 eventos desde 2016.')
            ->and(strpos($html, 'events-featured'))->toBeLessThan(strpos($html, '2 vezes'));
    });

    it('never leads with an event that happened once', function () {
        homeEvent('Mostra de Arcos', '2023-05-20');
        homeEvent('Feiras Novas', '2024-09-06');

        expect($this->get('/')->getContent())->not->toContain('events-featured');
    });

    it('puts the newest first, an upcoming one with its countdown', function () {
        homeRomaria();
        homeEvent('Mostra de Arcos', '2023-05-20', null, ['location' => 'Praça Municipal, Arcos de Valdevez']);
        homeEvent('Mercado de Natal', '2026-12-07', '2026-12-24');
        homeEvent('Feiras Novas', '2024-09-06');
        $html = $this->get('/')->assertSee('daqui a 5 dias')->assertSee('Arcos de Valdevez')->getContent();

        $order = array_map(fn ($text) => strpos($html, $text), ['Romaria', 'Mercado de Natal', 'Feiras Novas', 'Mostra de Arcos']);
        expect($order)->not->toContain(false)->and($order)->toBe(collect($order)->sort()->values()->all());
    });

    it('marks a running event as running', function () {
        homeEvent('Mercado de Natal', '2026-11-28', '2026-12-24');

        $this->get('/')->assertSee('a decorrer · até 24 dez')->assertSee('event-tag-running', false);
    });

    it('shows six cards and keeps the rest behind «Ver mais»', function (int $count, ?string $more) {
        foreach (range(1, $count) as $month) {
            homeEvent("Evento do mês {$month}", sprintf('2026-%02d-01', $month));
        }
        $html = $this->get('/')->getContent();

        if ($more === null) {
            expect($html)->not->toContain('<details class="events-more"');

            return;
        }
        $details = substr($html, strpos($html, '<details'));
        expect($details)->toContain($more)->toContain('Evento do mês 1')
            ->and(substr_count($html, 'class="card h-100 event-card"'))->toBe($count)
            ->and(strpos($html, 'Evento do mês 7'))->toBeLessThan(strpos($html, '<details'));
    })->with([
        'six fit' => [6, null],
        'one more' => [7, 'Ver mais 1 evento'],
        'many more' => [9, 'Ver mais 3 eventos'],
    ]);

    it('links an event to its page when there is one', function () {
        homeEvent('Feiras Novas', '2024-09-06', null, ['url' => 'https://example.com/feira']);

        $this->get('/')->assertSee('href="https://example.com/feira"', false);
    });

    it('sits between the range and the contacts', function () {
        signIn();
        makeProductType('Caixa');
        homeEvent('Feiras Novas', '2024-09-06');
        $html = $this->get('/')->getContent();

        expect(strpos($html, 'O que sai do atelier'))->toBeLessThan(strpos($html, 'id="events"'))
            ->and(strpos($html, 'id="events"'))->toBeLessThan(strpos($html, 'id="contacts"'));
    });
});
