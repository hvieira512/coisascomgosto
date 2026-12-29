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

    it('round-trips an accented name', function () {
        $medium = collect($this->getJson('/api/sizes/')->json('sizes'))->firstWhere('position', 2);

        expect($medium['name'])->toBe('Médio')
            ->and($this->getJson("/api/sizes/{$medium['id']}")->json('name'))->toBe('Médio');
    });
});
