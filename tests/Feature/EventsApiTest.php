<?php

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

describe('the dashboard\'s preview of the shop', function () {
    it('is the newest series as the home page draws it', function () {
        eventsCreate('Mercado de Natal', '2023-12-01');
        eventsCreate('XXV Feira do Artesanato', '2025-07-04', ['location' => 'Jardim Público, Viana do Castelo']);

        $this->get('/dashboard/events/preview')->assertOk()
            ->assertSee('class="card h-100 event-card"', false)
            ->assertSee('Feira do Artesanato')->assertDontSee('XXV')->assertDontSee('Mercado de Natal');
    });

    it('is nothing without events', function () {

        expect(trim($this->get('/dashboard/events/preview')->assertOk()->getContent()))->toBe('');
    });

    it('is for the owners only', function () {
        Auth::forgetGuards();
        $this->get('/dashboard/events/preview')->assertRedirect('/auth');
    });
});
