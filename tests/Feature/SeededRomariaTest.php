<?php

use App\Models\Event;
use App\Models\EventPhoto;
use Illuminate\Support\Carbon;

/*
 * The seeded Romaria d'Agonia: one edition a year since 2019, bar 2020 when
 * there was no fair, each with the photographs the owners chose.
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-12-02 12:00', 'Europe/Lisbon'));
    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();
});

it('seeds seven editions and none in 2020', function () {
    $years = Event::orderBy('starts_on')->get()->map(fn ($event) => $event->starts_on->year)->all();

    expect($years)->toBe([2019, 2021, 2022, 2023, 2024, 2025, 2026]);
});

it('gives every edition its photographs, in order', function () {
    $counts = Event::withCount('photos')->orderBy('starts_on')->get()
        ->mapWithKeys(fn ($event) => [$event->starts_on->year => $event->photos_count])->all();

    expect($counts)->toBe([2019 => 1, 2021 => 15, 2022 => 18, 2023 => 18, 2024 => 13, 2025 => 11, 2026 => 9])
        ->and(EventPhoto::pluck('url')->reject(fn ($url) => is_file(public_path($url)))->all())->toBe([]);
});

it('credits the photographs taken by someone else', function () {
    expect(EventPhoto::where('alt', 'like', '%©%')->orWhere('alt', 'like', '%VianaFestas%')->orderBy('id')->pluck('alt')->all())
        ->toBe(["Romaria d'Agonia 2021, fotografia © Arménio Belo", "Romaria d'Agonia 2022, fotografia VianaFestas"]);
});

it('shows 2020 as the one year missed', function () {
    $this->get('/')->assertOk()
        ->assertSee('Só falhámos 2020.')
        ->assertSee('alt="Romaria d&#039;Agonia 2026"', false);
});
