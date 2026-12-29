<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => signIn());

describe('the contacts API', function () {
    it('serves the seeded contact details', function () {
        $this->getJson('/api/contacts/')
            ->assertJsonPath('address', 'Viana do Castelo, Portugal')
            ->assertJsonPath('email', 'coisascomgosto@hotmail.com');
    });

    it('seeds the socials', function () {
        $body = $this->getJson('/api/contacts/')->json();

        expect($body['facebook_url'])->toContain('facebook.com')
            ->and($body['instagram_url'])->toContain('instagram.com');
    });

    it('derives the WhatsApp URL from the number', function () {
        $this->getJson('/api/contacts/')
            ->assertJsonPath('whatsapp', '939320334')
            ->assertJsonPath('whatsapp_url', 'https://wa.me/939320334');
    });

    it('replaces the details on update', function () {
        $this->putJson('/api/contacts/', [
            'address' => 'Rua Nova 1, Viana do Castelo',
            'email' => 'loja@example.com',
            'whatsapp' => '+351 912 345 678',
            'facebook_url' => 'https://facebook.com/x',
            'instagram_url' => 'https://instagram.com/x',
        ])->assertOk()->assertJsonPath('address', 'Rua Nova 1, Viana do Castelo');
    });

    it('strips spaces and the plus from the WhatsApp URL', function () {
        $this->putJson('/api/contacts/', ['whatsapp' => '+351 912 345 678']);

        $this->getJson('/api/contacts/')->assertJsonPath('whatsapp_url', 'https://wa.me/351912345678');
    });

    it('yields no WhatsApp URL for a blank number', function () {
        $this->putJson('/api/contacts/', ['address' => 'Só morada']);

        $this->getJson('/api/contacts/')->assertJsonPath('whatsapp_url', null);
    });

    it('treats an update as a full replacement', function () {
        $this->putJson('/api/contacts/', ['email' => 'novo@example.com']);

        $this->getJson('/api/contacts/')
            ->assertJsonPath('email', 'novo@example.com')
            ->assertJsonPath('address', null);
    });

    it('keeps a second e-mail and shows both in the footer', function () {
        $this->putJson('/api/contacts/', ['email' => 'geral@example.com', 'second_email' => 'loja@example.com'])
            ->assertOk()->assertJsonPath('second_email', 'loja@example.com');

        $this->get('/')->assertSee('mailto:geral@example.com', false)->assertSee('mailto:loja@example.com', false);
    });

    it('stays a singleton', function () {
        $this->putJson('/api/contacts/', ['email' => 'a@example.com']);
        $this->putJson('/api/contacts/', ['email' => 'b@example.com']);

        expect(DB::table('contacts')->count())->toBe(1);
    });

    // The schema seeds row 1; when it is gone, the update has to put it back.
    it('creates the row when it is missing', function () {
        DB::table('contacts')->delete();

        $this->putJson('/api/contacts/', ['email' => 'novo@example.com'])->assertOk()->assertJsonPath('email', 'novo@example.com');

        expect(DB::table('contacts')->pluck('id')->all())->toBe([1]);
    });
});

describe('update semantics', function () {
    it('clears a field that is omitted', function () {
        $this->putJson('/api/contacts/', ['address' => 'Só morada']);

        $this->getJson('/api/contacts/')
            ->assertJsonPath('address', 'Só morada')
            ->assertJsonPath('instagram_url', null);
    });

    it('keeps every field that is sent', function () {
        $payload = [
            'address' => 'Rua de Cardielos, n. 222',
            'email' => 'coisascomgosto@hotmail.com',
            'whatsapp' => '939320334',
            'maps_url' => 'https://maps.app.goo.gl/x',
            'facebook_url' => 'https://facebook.com/x',
            'instagram_url' => 'https://instagram.com/x',
        ];
        $this->putJson('/api/contacts/', $payload);

        expect($this->getJson('/api/contacts/')->json())->toMatchArray($payload);
    });

    // The dashboard shows this preview, so it must match the API.
    it('derives the WhatsApp URL from a spaced number', function () {
        $this->putJson('/api/contacts/', ['whatsapp' => '+351 939 320 334']);

        $this->getJson('/api/contacts/')->assertJsonPath('whatsapp_url', 'https://wa.me/351939320334');
    });
});

// Only the table-does-not-exist case is tolerated — the gap between a clone and
// the first migration. Anything else must reach the owners.
describe('contact injection', function () {
    // Faked rather than renaming the table: DDL commits the test's transaction.
    it('renders pages before the table exists', function () {
        DB::beforeExecuting(function (string $query) {
            if (str_contains($query, '`contacts`')) {
                $missing = new PDOException("SQLSTATE[42S02]: Base table or view not found: 1146 Table 'contacts' doesn't exist");
                $missing->errorInfo = ['42S02', 1146, "Table 'contacts' doesn't exist"];

                throw new QueryException('mysql', $query, [], $missing);
            }
        });

        $this->get('/')->assertOk()->assertSee('Coisas com Gosto', false);
    });

    it('does not hide a real database failure', function () {
        DB::beforeExecuting(function (string $query) {
            if (str_contains($query, '`contacts`')) {
                throw new PDOException("SQLSTATE[HY000] [2002] Can't connect to MySQL server");
            }
        });

        $this->withoutExceptionHandling();
        expect(fn () => $this->get('/'))->toThrow(Exception::class);
    });
});
