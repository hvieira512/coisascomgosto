<?php

beforeEach(fn () => signIn());

describe('sizes', function () {
    it('starts with the three the schema seeds', function () {
        expect($this->getJson('/api/sizes/')->json('sizes.*.name'))->toBe(['Pequeno', 'Médio', 'Grande']);
    });

    it('orders by position, not name', function () {
        $positions = $this->getJson('/api/sizes/')->json('sizes.*.position');
        $sorted = $positions;
        sort($sorted);

        expect($positions)->toBe($sorted);
    });

    it('creates a new one', function () {
        $this->postJson('/api/sizes/', ['name' => 'Extra grande', 'position' => 4])
            ->assertCreated()
            ->assertJsonPath('name', 'Extra grande');
    });

    it('refuses a name already taken with 409', function () {
        $this->postJson('/api/sizes/', ['name' => 'Pequeno'])->assertStatus(409);
    });

    it('round-trips an accented name', function () {
        $medium = collect($this->getJson('/api/sizes/')->json('sizes'))->firstWhere('position', 2);

        expect($medium['name'])->toBe('Médio')
            ->and($this->getJson("/api/sizes/{$medium['id']}")->json('name'))->toBe('Médio');
    });

    it('answers 404 for an unknown id', function () {
        $this->getJson('/api/sizes/9999')->assertNotFound();
    });
});
