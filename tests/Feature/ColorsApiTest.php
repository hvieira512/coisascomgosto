<?php

beforeEach(fn () => signIn());

describe('colours', function () {
    it('makes the hex optional', function () {
        $this->postJson('/api/colors/', ['name' => 'Green'])->assertCreated()->assertJsonPath('hex', null);
    });

    // Taking the only colour out of a set would leave a set the API refuses to make.
    it('is refused with 409 while a set uses it', function () {
        $white = makeColor('White');
        $set = makeColorSet('White', [$white['id']]);

        expect($this->deleteJson("/api/colors/{$white['id']}")->assertStatus(409)->json('message'))->toContain('1 colour set');
        expect($this->getJson("/api/color-sets/{$set['id']}")->json('colors.*.name'))->toBe(['White']);
    });
});
