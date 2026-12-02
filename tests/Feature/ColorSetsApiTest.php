<?php

beforeEach(fn () => signIn());

describe('colour sets', function () {
    it('keeps the colours in order', function () {
        $white = makeColor('White');
        $green = makeColor('Green');

        $response = $this->postJson('/api/color-sets/', ['name' => 'White and Green', 'color_ids' => [$white['id'], $green['id']]])->assertCreated();
        expect($response->json('colors.*.name'))->toBe(['White', 'Green']);
    });

    it('can be in no collection', function () {
        $white = makeColor('White');

        $this->postJson('/api/color-sets/', ['name' => 'Just White', 'color_ids' => [$white['id']]])
            ->assertCreated()
            ->assertJsonPath('collections', []);
    });

    it('nests its collections', function () {
        $collection = makeCollection('Barra da Saia');
        $white = makeColor('White');

        $response = $this->postJson('/api/color-sets/', ['name' => 'White', 'color_ids' => [$white['id']], 'collection_ids' => [$collection['id']]]);
        expect($response->json('collections.*.name'))->toBe(['Barra da Saia']);
    });

    it('answers 400 for an unknown colour', function () {
        $this->postJson('/api/color-sets/', ['name' => 'Ghost', 'color_ids' => [9999]])->assertStatus(400);
    });

    it('answers 400 for an unknown collection', function () {
        $white = makeColor('White');

        $this->postJson('/api/color-sets/', ['name' => 'X', 'color_ids' => [$white['id']], 'collection_ids' => [9999]])->assertStatus(400);
    });

    // Which is why the name is not scoped to a collection: it is one set.
    it('can be in several collections', function () {
        $first = makeCollection('First');
        $second = makeCollection('Second');
        $white = makeColor('White');

        $response = $this->postJson('/api/color-sets/', [
            'name' => 'White and Green',
            'color_ids' => [$white['id']],
            'collection_ids' => [$first['id'], $second['id']],
        ])->assertCreated();
        expect(collect($response->json('collections.*.name'))->sort()->values()->all())->toBe(['First', 'Second']);
    });

    // Two collections each with their own "White and Green" was the old shape,
    // and it made the same combination exist twice.
    it('takes the name across the whole catalogue', function () {
        $first = makeCollection('First');
        $second = makeCollection('Second');
        $white = makeColor('White');
        $payload = ['name' => 'White and Green', 'color_ids' => [$white['id']]];

        $this->postJson('/api/color-sets/', [...$payload, 'collection_ids' => [$first['id']]])->assertCreated();
        $this->postJson('/api/color-sets/', [...$payload, 'collection_ids' => [$second['id']]])->assertStatus(409);
    });

    it('replaces its colours wholesale on update', function () {
        $white = makeColor('White');
        $green = makeColor('Green');
        $red = makeColor('Red');
        $made = makeColorSet('White and Green', [$white['id'], $green['id']]);

        $response = $this->putJson("/api/color-sets/{$made['id']}", ['name' => 'Red only', 'color_ids' => [$red['id']]])->assertOk();
        expect($response->json('colors.*.name'))->toBe(['Red']);
    });

    it('collapses repeated colour ids', function () {
        $white = makeColor('White');

        $this->postJson('/api/color-sets/', ['name' => 'Doubled', 'color_ids' => [$white['id'], $white['id']]])
            ->assertCreated()
            ->assertJsonCount(1, 'colors');
    });

    it('filters by collection', function () {
        $collection = makeCollection('Barra da Saia');
        $white = makeColor('White');
        makeColorSet('Owned', [$white['id']], [$collection['id']]);
        makeColorSet('Unowned', [$white['id']]);

        $body = $this->getJson("/api/color-sets/?collection_id={$collection['id']}")->json();
        expect(array_column($body['color_sets'], 'name'))->toBe(['Owned'])
            ->and($body['pagination']['total'])->toBe(1);
    });
});

describe('pieces', function () {
    it('counts the pieces a colour set is offered in', function () {
        $set = makeColorSet('Preto e Branco');
        makeVariant(makeProduct('Caixa'), $set);
        makeVariant(makeProduct('Moldura'), $set);

        expect($this->getJson("/api/color-sets/{$set['id']}")->json('pieces'))->toBe(2)
            ->and($this->getJson('/api/color-sets/')->json('color_sets.0.pieces'))->toBe(2);
    });
});
