<?php

use App\Models\Contact;
use App\Rules\PortugueseNif;

/*
 * The seller is a sole trader: the footer names them with their NIF and the
 * address, and links the order terms, privacy policy, complaints book and
 * dispute resolution. 123456789 is a well-formed NIF nobody holds.
 */

function legalFooter(string $path = '/'): string
{
    $html = test()->get($path)->getContent();
    $start = strpos($html, '<footer');

    return substr($html, $start, strpos($html, '</footer>', $start) - $start);
}

function legalSeller(): void
{
    Contact::shop()->update(['seller_name' => 'Fernando Teste', 'seller_nif' => '123456789']);
}

describe('the NIF check', function () {
    it('accepts a NIF whose check digit matches', function (string $nif) {
        expect(PortugueseNif::valid($nif))->toBeTrue();
    })->with(['123456789', '501964843', '100000002', 'check digit 0 from a remainder of 0' => '100000010']);

    it('refuses anything else', function (string $nif) {
        expect(PortugueseNif::valid($nif))->toBeFalse();
    })->with(['wrong check digit' => '123456780', 'eight digits' => '12345678', 'ten digits' => '1234567890',
        'letters' => 'abc456789', 'spaced' => '123 456 789', 'empty' => '']);
});

describe('the seller fields', function () {
    beforeEach(fn () => signIn());

    it('stores the seller name and NIF with the contacts', function () {
        $this->putJson('/api/contacts/', ['seller_name' => 'Fernando Teste', 'seller_nif' => '123456789'])
            ->assertOk()->assertJsonPath('seller_name', 'Fernando Teste')->assertJsonPath('seller_nif', '123456789');
    });

    it('refuses a NIF with the wrong check digit', function () {
        $this->putJson('/api/contacts/', ['seller_nif' => '123456780'])->assertStatus(400);

        expect(Contact::shop()->seller_nif)->toBeNull();
    });

    it('clears them when omitted, like every other contact field', function () {
        legalSeller();
        $this->putJson('/api/contacts/', ['email' => 'a@example.com'])->assertOk();

        expect(Contact::shop()->only('seller_name', 'seller_nif'))->toBe(['seller_name' => null, 'seller_nif' => null]);
    });

    it('has inputs for them on the dashboard contacts page', function () {
        $this->get('/dashboard/contacts')->assertSee('id="cf-seller_name"', false)->assertSee('id="cf-seller_nif"', false)
            ->assertSee('Nome do vendedor', false);
    });
});

describe('the footer', function () {
    it('names the seller, the NIF and the address on every store page', function (string $path) {
        legalSeller();

        expect(legalFooter($path))->toContain('Informação legal')
            ->toContain('CoisasComGosto® · Fernando Teste · NIF 123456789 · Viana do Castelo, Portugal');
    })->with(['/', '/products', '/terms', '/privacy', '/not-found']);

    it('leaves out what has not been filled in, with no placeholder', function () {
        $footer = legalFooter();

        expect($footer)->toContain('CoisasComGosto® · Viana do Castelo, Portugal</p>')->not->toContain('NIF');
    });

    it('links the terms, the dispute resolution, the privacy policy and the complaints book', function () {
        expect(legalFooter())
            ->toContain('href="/terms"')->toContain('href="/terms#disputes"')->toContain('href="/privacy"')
            ->toContain('href="https://www.livroreclamacoes.pt/" target="_blank" rel="noopener"');
    });
});

describe('the legal pages', function () {
    it('sets out the order terms', function () {
        legalSeller();

        $this->get('/terms')->assertOk()
            ->assertSee('<title>Encomendas e condições · Coisas com Gosto</title>', false)
            ->assertSee('Fernando Teste, trabalhador independente (NIF 123456789)', false)
            ->assertSee(['MB WAY', 'CTT', 'Decreto-Lei n.º 24/2014', '14 dias', 'Decreto-Lei n.º 84/2021', '3 anos'], false)
            ->assertSee('id="disputes"', false)
            ->assertSee(['https://www.ciab.pt', 'https://www.consumidor.gov.pt', 'Lei n.º 144/2015'], false)
            ->assertDontSee('ec.europa.eu/consumers/odr', false);
    });

    it('reads without a seller name or NIF', function () {
        $this->get('/terms')->assertOk()
            ->assertSee('vendidas por um trabalhador independente, com oficina em Viana do Castelo, Portugal.', false)
            ->assertDontSee('NIF', false);
    });

    it('sets out the privacy policy', function () {
        legalSeller();

        $this->get('/privacy')->assertOk()
            ->assertSee('<title>Política de privacidade · Coisas com Gosto</title>', false)
            ->assertSee(['Fernando Teste', 'mailto:geral@coisascomgosto.pt', 'netcup', 'Backblaze B2, num centro de dados na União Europeia (Países Baixos)', 'https://www.cnpd.pt'], false);
    });
});
