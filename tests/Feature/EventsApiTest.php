<?php

use Illuminate\Support\Facades\Auth;

beforeEach(fn () => signIn());

describe('the events API', function () {
    it('answers an empty page on an empty table', function () {
        $this->getJson('/api/events/')
            ->assertJsonPath('events', [])
            ->assertJsonPath('pagination.total', 0);
    });

    it('reads back what was created', function () {
        $made = created('/api/events/', ['name' => 'Mostra de Artesanato', 'starts_on' => '2025-08-12', 'location' => 'Viana do Castelo']);

        $this->getJson("/api/events/{$made['id']}")
            ->assertJsonPath('name', 'Mostra de Artesanato')
            ->assertJsonPath('location', 'Viana do Castelo');
    });

    it('derives the year from the start date', function () {
        expect(created('/api/events/', ['name' => 'Feira de Artesanato', 'starts_on' => '2023-05-01'])['year'])->toBe('2023');
    });

    it('leaves the optional fields null', function () {
        $made = created('/api/events/', ['name' => 'Feira de Artesanato', 'starts_on' => '2025-08-12']);

        expect($made['ends_on'])->toBeNull()->and($made['url'])->toBeNull();
    });

    it('lists the most recent first', function () {
        makeEvent('Antiga', '2021-06-01');
        makeEvent('Recente', '2025-06-01');
        makeEvent('Intermédia', '2023-06-01');

        expect($this->getJson('/api/events/')->json('events.*.name'))->toBe(['Recente', 'Intermédia', 'Antiga']);
    });

    it('searches by name or location', function () {
        makeEvent('Feira do Livro', '2025-01-01', null, ['location' => 'Porto']);
        makeEvent('Mercado de Natal', '2025-12-01', null, ['location' => 'Braga']);

        expect($this->getJson('/api/events/?q=Livro')->json('events.*.name'))->toBe(['Feira do Livro'])
            ->and($this->getJson('/api/events/?q=Braga')->json('events.*.name'))->toBe(['Mercado de Natal']);
    });

    it('updates the event', function () {
        $made = makeEvent('Nome antigo', '2025-01-01');

        $this->putJson("/api/events/{$made->id}", ['name' => 'Nome novo', 'starts_on' => '2025-01-01'])
            ->assertOk()->assertJsonPath('name', 'Nome novo');
    });

    it('deletes it', function () {
        $made = makeEvent();

        $this->deleteJson("/api/events/{$made->id}")->assertOk();
        $this->getJson("/api/events/{$made->id}")->assertNotFound();
    });

    it('refuses missing required fields with 400', function () {
        $this->postJson('/api/events/', ['name' => 'Sem data'])->assertStatus(400);
        $this->postJson('/api/events/', ['starts_on' => '2025-01-01'])->assertStatus(400);
    });
});

describe('the dashboard\'s preview of the shop', function () {
    it('is the newest series as the home page draws it', function () {
        makeEvent('Mercado de Natal', '2023-12-01');
        makeEvent('XXV Feira do Artesanato', '2025-07-04', null, ['location' => 'Jardim Público, Viana do Castelo']);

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
