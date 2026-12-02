<?php

use App\Support\TypeIcons;

/*
 * The tile a piece with no photograph gets: a wash of its first colour with its
 * type's icon, drawn by static/js/core/placeholder.js. The icon is resolved on
 * the server (App\Support\TypeIcons), which is what most of this covers.
 */

beforeEach(fn () => signIn());

describe('a product type icon', function () {
    it('round-trips', function () {
        $this->postJson('/api/product-types/', ['name' => 'Coração', 'icon' => 'heart'])
            ->assertCreated()->assertJsonPath('icon', 'heart');
    });

    it('is optional', function () {
        expect(makeProductType('Sem ícone')['icon'])->toBeNull();
    });

    it('can be updated', function () {
        $created = makeProductType('Moldura');

        $this->putJson("/api/product-types/{$created['id']}", ['name' => 'Moldura', 'icon' => 'image'])
            ->assertJsonPath('icon', 'image');
    });

    it("is exposed on the type's products", function () {
        $type = makeProductType('Caixa', icon: 'box');
        $product = makeProduct('Caixa Redonda', typeId: $type['id']);

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('type.icon', 'box');
    });

    it('is always resolved on a product, guessed from the name when the type has none', function () {
        $type = makeProductType('Coração');
        expect($type['icon'])->toBeNull();

        $product = makeProduct('Coração de Viana', typeId: $type['id']);

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('type.icon', 'heart');
    });

    it('falls back to the default for an unrecognisable name', function () {
        $type = makeProductType('Qualquer coisa');
        $product = makeProduct('Uma peça', typeId: $type['id']);

        $this->getJson("/api/products/{$product['id']}")->assertJsonPath('type.icon', 'gift');
    });

    it('stays unresolved on the types endpoint', function () {
        // The dashboard offers "Adivinhar pelo nome" only while null still means null.
        $created = makeProductType('Coração');

        $this->getJson("/api/product-types/{$created['id']}")->assertJsonPath('icon', null);
    });
});

describe('guessing an icon', function () {
    it('lets an explicit icon win', function () {
        expect(TypeIcons::for('star', 'Caixa'))->toBe('star');
    });

    it('guesses from the name', function () {
        expect(TypeIcons::for(null, 'Coração de Viana'))->toBe('heart')
            ->and(TypeIcons::for(null, 'Moldura pequena'))->toBe('image')
            ->and(TypeIcons::for(null, 'Caixa'))->toBe('box');
    });

    it('ignores accents and case', function () {
        expect(TypeIcons::for(null, 'CORACAO'))->toBe('heart');
    });

    // Hugo's choice for the hoop; the dashed circle read as "loading".
    it('draws a bastidor as a flower', function () {
        expect(TypeIcons::for(null, 'Bastidor bordado'))->toBe('flower-2');
    });

    // An icon missing from the sprite draws nothing at all.
    it('only offers icons the sprite has', function () {
        $sprite = file_get_contents(public_path('static/icons/lucide.svg'));
        preg_match_all('/\["([a-z0-9-]+)", "/', file_get_contents(public_path('static/js/dashboard/types/main.js')), $picker);
        preg_match_all("/=> '([a-z0-9-]+)'/", file_get_contents(app_path('Support/TypeIcons.php')), $guesses);

        foreach ([...$picker[1], ...$guesses[1], TypeIcons::DEFAULT] as $icon) {
            expect($sprite)->toContain("<symbol id=\"{$icon}\"");
        }
        expect($picker[1])->toContain('flower-2')->not->toContain('circle-dashed');
    });

    it('gives an unknown name the default', function () {
        expect(TypeIcons::for(null, 'Qualquer coisa'))->toBe('gift');
    });

    it('gives a missing type the default', function () {
        expect(TypeIcons::for(null, null))->toBe('gift');
    });
});

describe('the placeholder module', function () {
    it('is imported by everything that draws a tile', function (string $path) {
        expect(file_get_contents(base_path($path)))->toContain('import { ProductPlaceholder }');
    })->with([
        'public/static/js/store/catalogue/cards.js',
        'public/static/js/store/gallery.js',
        'public/static/js/dashboard/products/fetch.js',
    ]);

    it('is no longer a script tag', function (string $page) {
        // Loaded for its side effect, it would hide a missing import.
        $this->get($page)->assertDontSee('src="/static/js/core/placeholder.js"', false);
    })->with(['/products', '/dashboard/products']);
});

it('keeps the load-bearing rules of the tile', function () {
    // Without these the icon sits top-left, or the circle's cqw width resolves
    // against the viewport. A comment-stripping regex deleted this block once.
    $css = file_get_contents(base_path('public/static/css/theme.css'));
    $block = explode('}', explode('.product-placeholder {', $css)[1])[0];

    expect($block)->toContain('display: flex')
        ->toContain('align-items: center')
        ->toContain('justify-content: center')
        ->toContain('container-type: inline-size');
});

it('styles the tile where both halves of the product load it', function () {
    // The dashboard draws this tile too, and does not load store.css.
    $this->get('/dashboard/products')->assertDontSee('css/store.css', false);

    $store = file_get_contents(base_path('public/static/css/store.css'));
    expect($store)->not->toMatch('/^\.product-placeholder \{/m')
        ->not->toMatch('/^\.product-placeholder-circle \{/m');
});

it('moves stored Font Awesome icons to their Lucide names', function () {
    $heart = makeProductType('Coracao', icon: 'fa-heart');
    $bottle = makeProductType('Abre', icon: 'fa-wine-bottle');
    $odd = makeProductType('Outra', icon: 'fa-anchor');

    (require database_path('migrations/2026_11_30_000001_move_type_icons_to_lucide.php'))->up();

    expect(DB::table('product_types')->whereIn('id', [$heart['id'], $bottle['id'], $odd['id']])->orderBy('id')->pluck('icon')->all())
        ->toBe(['heart', 'bottle-wine', null]);
});
