<?php

beforeEach(fn () => signIn());

describe('colours', function () {
    it('creates one with a hex', function () {
        $this->postJson('/api/colors/', ['name' => 'White', 'hex' => '#FFFFFF'])->assertCreated()->assertJsonPath('hex', '#FFFFFF');
    });

    it('makes the hex optional', function () {
        $this->postJson('/api/colors/', ['name' => 'Green'])->assertCreated()->assertJsonPath('hex', null);
    });

    it('refuses a name already taken with 409', function () {
        makeColor('White');

        $this->postJson('/api/colors/', ['name' => 'White'])->assertStatus(409);
    });

    it('answers 404 for an unknown id', function () {
        $this->getJson('/api/colors/9999')->assertNotFound();
    });

    it('leaves the sets it was in when deleted', function () {
        $white = makeColor('White');
        $green = makeColor('Green');
        $set = makeColorSet('White and Green', [$white['id'], $green['id']]);

        $this->deleteJson("/api/colors/{$green['id']}");

        expect($this->getJson("/api/color-sets/{$set['id']}")->json('colors.*.name'))->toBe(['White']);
    });
});
