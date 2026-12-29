<?php

use App\Support\Format;

/*
 * The landing page's sections, and the footer the contacts live in, which
 * every page of the shop carries. How it looks is in the browser's
 * StoreHomeTest.
 */

beforeEach(fn () => signIn());

/** The footer, which is where the contacts live, on the page at $path. */
function homePageFooter(string $path = '/'): string
{
    $html = test()->get($path)->getContent();
    $start = strpos($html, '<footer');

    return substr($html, $start, strpos($html, '</footer>', $start) - $start);
}

/** Drop screen-reader-only spans, then all tags, leaving what is seen. */
function homePageVisibleText(string $markup): string
{
    $markup = preg_replace('#<span class="visually-hidden">.*?</span>#s', '', $markup);
    // A line-break hint inside a handle, not a gap in it.
    $markup = str_replace('<wbr>', '', $markup);

    return preg_replace('/<[^>]+>/', ' ', $markup);
}

describe('the landing page', function () {
    it('renders at the root', function () {
        $this->get('/')->assertOk()->assertSee('Coisas com Gosto', false);
    });

    it('leads with the pieces, then tells the story', function () {
        $piece = makeProduct('Caixa Redonda');
        $variant = makeVariant($piece);
        attachPhoto($piece['id'], $variant['id'], '/static/img/products/caixa-redonda-dourado.jpg');
        $html = $this->get('/')->getContent();

        // Each section's own heading, not the navbar links or the hero's CTA,
        // which share the same words; the contacts close the page, in the footer.
        $positions = array_map(fn ($h) => strpos($html, $h), [
            'O que sai do atelier',
            'O que é tão nosso',
            'Do risco à peça',
            'id="contacts"',
        ]);
        expect($positions)->not->toContain(false);
        $sorted = $positions;
        sort($sorted);
        expect($positions)->toBe($sorted);
    });

    it('keeps the contacts in the footer, not the navbar', function () {
        $html = $this->get('/')->getContent();
        $navStart = strpos($html, '<nav');
        $navbar = substr($html, $navStart, strpos($html, '</nav>') - $navStart);

        expect($navbar)->not->toContain('wa.me')
            ->and(homePageFooter())->toContain('id="contacts"')->toContain('wa.me');
    });

    // The footer is in the layout, so the contacts are one scroll away anywhere.
    it('carries the contacts on every page of the shop', function (string $path) {
        expect(homePageFooter($path))->toContain('id="contacts"')->toContain('wa.me/939320334');
    })->with(['/', '/products', '/not-found']);

    it('sets the contacts as type, not cards', function () {
        $contacts = homePageFooter();

        expect($contacts)->not->toContain('card')
            ->not->toContain('contact-icon');
    });

    it('shows the contact values under their headings, not just the labels', function () {
        $visible = homePageVisibleText(homePageFooter());

        expect($visible)->toContain('coisascomgosto@hotmail.com')->toContain('939320334')
            ->toContain('Fale connosco')->toContain('Siga-nos')->toContain('Viana do Castelo');
    });

    it('shows one email address, the shop\'s', function () {
        preg_match_all('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', $this->get('/')->getContent(), $found);

        expect(array_unique($found[0]))->toBe(['coisascomgosto@hotmail.com']);
    });

    // The URL is still the link.
    it('shows the social handle, not the URL', function () {
        $footer = homePageFooter();

        expect(homePageVisibleText($footer))->toContain('coisascomgosto.vianadocastelo')
            ->not->toContain('https://www.instagram.com')
            ->and($footer)->toContain('facebook.com/coisascomgosto.vianadocastelo');
    });

    // Both drew the same at-sign once, so the two networks looked alike.
    it('marks Instagram and Facebook with their own brand icons', function () {
        $footer = homePageFooter();

        expect($footer)->toContain('lucide.svg#brand-instagram')->toContain('lucide.svg#brand-facebook')
            ->not->toContain('lucide.svg#at-sign')
            ->and(file_get_contents(public_path('static/icons/lucide.svg')))
            ->toContain('<symbol id="brand-instagram"')->toContain('<symbol id="brand-facebook"');
    });

    // The address is a tile like the other contacts, the whole tile the map link.
    it('links the address tile to the map', function () {
        expect(homePageFooter())->toMatch('~<a class="list-row" href="https://maps.app.goo.gl/bAYkhcE3gvaKDw5W9" target="_blank" rel="noopener">\s*<span class="disc[^>]*><svg[^>]*><use href="/static/icons/lucide.svg#map-pin">~')
            ->toContain('<span class="list-row-sub">Morada</span>');
    });

    // PUT is a full replacement, so omitting maps_url is how it is cleared.
    it('renders the address as a plain tile without a map link', function () {
        $this->putJson('/api/contacts/', ['address' => 'Viana do Castelo']);

        expect(homePageFooter())->not->toContain('maps.app.goo.gl')
            ->toMatch('~<div class="list-row">\s*<span class="disc[^>]*><svg[^>]*><use href="/static/icons/lucide.svg#map-pin">~')
            ->toContain('Viana do Castelo');
    });

    it('has a reserved-area link', function () {
        $this->get('/')->assertSee('Área reservada', false);
    });

    it('omits the range section on an empty catalogue', function () {
        $this->get('/')->assertOk()
            ->assertDontSee('O que sai do atelier', false)
            ->assertSee('id="origem"', false)
            ->assertSee('id="contacts"', false);
    });
});

describe('socialHandle', function () {
    it('reduces a profile URL to the handle', function (?string $url, ?string $handle) {
        expect(Format::socialHandle($url))->toBe($handle);
    })->with([
        'instagram URL' => ['https://www.instagram.com/coisascomgosto.vianadocastelo/', 'coisascomgosto.vianadocastelo'],
        'facebook URL without a trailing slash' => ['https://www.facebook.com/coisascomgosto.vianadocastelo', 'coisascomgosto.vianadocastelo'],
        'nested path takes the last segment' => ['https://facebook.com/pages/loja', 'loja'],
        'a bare handle passes through' => ['coisascomgostovc', 'coisascomgostovc'],
        // Better a visible URL than an empty card.
        'a domain with no path falls back to the URL' => ['https://facebook.com', 'https://facebook.com'],
        'null stays null' => [null, null],
    ]);
});
