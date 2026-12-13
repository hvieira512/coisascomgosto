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

    // Taking the only colour out of a set would leave a set the API refuses to make.
    it('is refused with 409 while a set uses it', function () {
        $white = makeColor('White');
        $set = makeColorSet('White', [$white['id']]);

        expect($this->deleteJson("/api/colors/{$white['id']}")->assertStatus(409)->json('message'))->toContain('1 colour set');
        expect($this->getJson("/api/color-sets/{$set['id']}")->json('colors.*.name'))->toBe(['White']);
    });

    it('goes when no set uses it', function () {
        $white = makeColor('White');

        $this->deleteJson("/api/colors/{$white['id']}")->assertOk();
        $this->getJson("/api/colors/{$white['id']}")->assertNotFound();
    });
});
