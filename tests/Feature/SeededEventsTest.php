<?php

use App\Models\Event;
use App\Models\EventPhoto;
use Illuminate\Support\Carbon;

/*
 * The seeded fairs: the Romaria d'Agonia every August since 2013, bar 2020 when
 * there was none, and the Christmas market since 2022, each with the
 * photographs the owners chose.
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-02 12:00', 'Europe/Lisbon'));
    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
});

function seededPhotoCounts(string $name): array
{
    return Event::where('name', $name)->withCount('photos')->orderBy('starts_on')->get()
        ->mapWithKeys(fn ($event) => [$event->starts_on->year => $event->photos_count])->all();
}

it('seeds a Romaria every year since 2013 but 2020, with its photographs', function () {
    expect(seededPhotoCounts("Exposição/Feira de Artesanato da Romaria d'Agonia"))->toBe([
        2013 => 1, 2014 => 2, 2015 => 1, 2016 => 10, 2017 => 10, 2018 => 9,
        2019 => 1, 2021 => 15, 2022 => 18, 2023 => 18, 2024 => 13, 2025 => 11, 2026 => 9,
    ]);
});

it('seeds the Christmas market since 2022, on the avenue from 2025', function () {
    expect(seededPhotoCounts('Mercado de Natal'))->toBe([2022 => 7, 2023 => 13, 2024 => 16, 2025 => 12])
        ->and(Event::where('name', 'Mercado de Natal')->orderBy('starts_on')->pluck('location')->unique()->values()->all())
        ->toBe(['Praça da Liberdade, Viana do Castelo', 'Avenida dos Combatentes, Viana do Castelo']);
});

it('points every event photograph at a file in the repository', function () {
    expect(EventPhoto::pluck('url')->reject(fn ($url) => is_file(public_path($url)))->all())->toBe([]);
});

it('says which pictures are not the workshop\'s own', function () {
    expect(EventPhoto::where('alt', 'like', '%, %')->orderBy('id')->pluck('alt')->all())->toBe([
        "Romaria d'Agonia 2013, o cartaz da festa",
        "Romaria d'Agonia 2021, fotografia © Arménio Belo",
        "Romaria d'Agonia 2022, fotografia VianaFestas",
    ]);
});

it('leads with the Romaria, its years but 2020, and lists the market after', function () {
    $this->get('/')->assertOk()
        ->assertSeeInOrder(['Exposição/Feira de Artesanato da Romaria d&#039;Agonia', '>2019</button>', '>2021</button>', 'Mercado de Natal', '4 vezes'], false)
        ->assertDontSee('>2020<', false)
        ->assertSee('alt="Romaria d&#039;Agonia 2026"', false)
        ->assertSee('alt="Mercado de Natal 2025"', false);
});
