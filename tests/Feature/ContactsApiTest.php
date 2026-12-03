<?php

use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(fn () => signIn());

/** The footer, which is where the contacts live, on the page at $path. */
function contactsSection(string $path = '/'): string
{
    $html = test()->get($path)->getContent();
    $start = strpos($html, '<footer');

    return substr($html, $start, strpos($html, '</footer>', $start) - $start);
}

/** Drop screen-reader-only spans, then all tags, leaving what is seen. */
function contactsVisibleText(string $markup): string
{
    $markup = preg_replace('#<span class="visually-hidden">.*?</span>#s', '', $markup);
    // A line-break hint inside a handle, not a gap in it.
    $markup = str_replace('<wbr>', '', $markup);

    return preg_replace('/<[^>]+>/', ' ', $markup);
}

describe('the contacts API', function () {
    it('serves the seeded contact details', function () {
        $this->getJson('/api/contacts/')
            ->assertJsonPath('address', 'Viana do Castelo, Portugal')
            ->assertJsonPath('email', 'geral@coisascomgosto.pt');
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

    // The WhatsApp number is the phone number, by design.
    it('has no separate phone field', function () {
        expect($this->getJson('/api/contacts/')->json())->not->toHaveKey('phone');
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
            'três mãos-cheias de tempo',
            'id="contacts"',
        ]);
        expect($positions)->not->toContain(false);
        $sorted = $positions;
        sort($sorted);
        expect($positions)->toBe($sorted);
    });

    it('shows the range before the workshop story', function () {
        makeProductType('Caixa');
        $html = $this->get('/')->getContent();

        expect(strpos($html, 'O que sai do atelier'))->toBeLessThan(strpos($html, 'id="origem"'));
    });

    it('keeps the contacts in the footer, not the navbar', function () {
        $html = $this->get('/')->getContent();
        $navStart = strpos($html, '<nav');
        $navbar = substr($html, $navStart, strpos($html, '</nav>') - $navStart);

        expect($navbar)->not->toContain('wa.me')
            ->and(contactsSection())->toContain('id="contacts"')->toContain('wa.me');
    });

    // The footer is in the layout, so the contacts are one scroll away anywhere.
    it('carries the contacts on every page of the shop', function (string $path) {
        expect(contactsSection($path))->toContain('id="contacts"')->toContain('wa.me/939320334');
    })->with(['/', '/products', '/not-found']);

    it('sets the contacts as type, not cards', function () {
        $contacts = contactsSection();

        expect($contacts)->not->toContain('card')
            ->not->toContain('contact-icon');
    });

    // One canvas down the page: no navy band, no darker beige band; what stands
    // out does so as a white card.
    it('closes on the white footer, with no band of another colour', function () {
        $html = $this->get('/')->getContent();
        preg_match('/<footer[^>]*>/', $html, $tag);

        expect($html)->not->toContain('data-bs-theme="dark"')
            ->not->toContain('bg-body-secondary')
            ->and($tag[0])->toContain('store-footer');
    });

    it('shows the contact values, not just the labels', function () {
        $visible = contactsVisibleText(contactsSection());

        expect($visible)->toContain('geral@coisascomgosto.pt')->toContain('939320334');
    });

    it('shows the social handle, not the URL', function () {
        $visible = contactsVisibleText(contactsSection());

        expect($visible)->toContain('coisascomgosto.vianadocastelo')
            ->not->toContain('https://www.instagram.com');
    });

    // Each row names its way over the value, for the eye and a screen reader alike.
    it('names every way to reach the shop', function () {
        $footer = contactsSection();

        foreach (['E-mail', 'WhatsApp', 'Facebook', 'Instagram'] as $label) {
            expect($footer)->toContain("<span class=\"list-row-sub\">{$label}</span>");
        }
        expect(contactsVisibleText($footer))->toContain('Fale connosco')->toContain('Siga-nos')->toContain('Viana do Castelo');
    });

    // Both drew the same at-sign once, so the two networks looked alike.
    it('marks Instagram and Facebook with their own brand icons', function () {
        $footer = contactsSection();

        expect($footer)->toContain('lucide.svg#brand-instagram')->toContain('lucide.svg#brand-facebook')
            ->not->toContain('lucide.svg#at-sign')
            ->and(file_get_contents(public_path('static/icons/lucide.svg')))
            ->toContain('<symbol id="brand-instagram"')->toContain('<symbol id="brand-facebook"');
    });

    // The address is a tile like the other contacts, the whole tile the map link.
    it('links the address tile to the map', function () {
        expect(contactsSection())->toMatch('~<a class="list-row" href="https://maps.app.goo.gl/bAYkhcE3gvaKDw5W9" target="_blank" rel="noopener">\s*<span class="disc[^>]*><svg[^>]*><use href="/static/icons/lucide.svg#map-pin">~')
            ->toContain('<span class="list-row-sub">Morada</span>');
    });

    // PUT is a full replacement, so omitting maps_url is how it is cleared.
    it('renders the address as a plain tile without a map link', function () {
        $this->putJson('/api/contacts/', ['address' => 'Viana do Castelo']);

        expect(contactsSection())->not->toContain('maps.app.goo.gl')
            ->toMatch('~<div class="list-row">\s*<span class="disc[^>]*><svg[^>]*><use href="/static/icons/lucide.svg#map-pin">~')
            ->toContain('Viana do Castelo');
    });

    it('has a reserved-area link instead of Entrar', function () {
        $this->get('/')->assertSee('Área reservada', false)->assertDontSee('>Entrar<', false);
    });

    it('is styled by Bootstrap alone', function () {
        $this->get('/')->assertSee('bootstrap/bootstrap.min.css', false)->assertDontSee('bulma', false);
    });

    it('shows the logo in the navbar', function () {
        $this->get('/')->assertSee('img/logo.png', false)->assertSee('navbar-brand', false);
    });

    it('renders the contact details', function () {
        $this->get('/')
            ->assertSee('geral@coisascomgosto.pt', false)
            ->assertSee('wa.me/939320334', false)
            ->assertSee('facebook.com/coisascomgosto.vianadocastelo', false);
    });

    it('omits the range section on an empty catalogue', function () {
        $this->get('/')->assertOk()
            ->assertDontSee('O que sai do atelier', false)
            ->assertSee('id="origem"', false)
            ->assertSee('id="contacts"', false);
    });
});

describe('error pages', function () {
    it('answers an unknown page with the custom 404', function () {
        $this->get('/not-found')->assertNotFound()->assertSee('Página não encontrada', false)->assertSee('404', false);
    });

    it('keeps the site chrome on the 404', function () {
        $this->get('/not-found')->assertSee('bootstrap/bootstrap.min.css', false)->assertSee('Coisas com Gosto', false);
    });

    // The shell renders, as a 404; the page's JS shows the error state.
    it('renders the product page shell for an unknown product', function () {
        $this->get('/products/9999')->assertNotFound()->assertSee('id="detail-error"', false);
    });

    it('keeps an API 404 as JSON', function () {
        expect($this->get('/api/not-found')->assertNotFound()->headers->get('Content-Type'))->toStartWith('application/json');
    });

    it('keeps an API resource 404 as JSON', function () {
        expect($this->get('/api/products/9999')->assertNotFound()->headers->get('Content-Type'))->toStartWith('application/json');
    });
});

describe('the dashboard contacts page', function () {
    it('has an input for every field', function () {
        $page = $this->get('/dashboard/contacts');

        foreach (['address', 'maps_url', 'email', 'whatsapp', 'facebook_url', 'instagram_url'] as $name) {
            $page->assertSee("id=\"cf-{$name}\"", false);
        }
    });

    it('loads its module', function () {
        $this->get('/dashboard/contacts')->assertSee('js/dashboard/contacts.js', false)->assertSee('id="contact-form"', false);
    });

    it('is in the sidebar', function () {
        $this->get('/dashboard/contacts')->assertSee('/dashboard/contacts', false)->assertSee('Contactos', false);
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
            'email' => 'geral@coisascomgosto.pt',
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

// Only the table-does-not-exist case is tolerated — the gap between a clone and
// the first migration. Anything else must reach the owners.
describe('contact injection', function () {
    it('renders pages before the table exists', function () {
        Schema::rename('contacts', 'contacts_aside');
        try {
            $this->get('/')->assertOk()->assertSee('Coisas com Gosto', false);
        } finally {
            Schema::rename('contacts_aside', 'contacts');
        }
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
