<?php

use App\Models\Product;

/*
 * Which pieces the landing page shows: the hero's stack and the row under it
 * both take the newest pieces with a photograph, each with the photograph of
 * its first photographed colourway.
 */

beforeEach(fn () => signIn());

const SHOWCASE_PHOTO = '/static/img/products/caixa-redonda-dourado.jpg';

/**
 * A piece offered in $sets colour sets; $photographed of them (the first ones)
 * have a photograph at "/static/img/products/<slug>-<n>.jpg".
 */
function showcasePiece(string $name, ?array $type = null, int $sets = 1, int $photographed = 1): array
{
    $piece = makeProduct($name, typeId: ($type ?? productType())['id']);
    for ($n = 1; $n <= $sets; $n++) {
        $set = makeColorSet("{$name} {$n}", [makeColor("{$name} tom {$n}", '#C9A227')['id']]);
        $variant = makeVariant($piece, $set);
        if ($n <= $photographed) {
            created("/api/products/{$piece['id']}/images", ['url' => SHOWCASE_PHOTO, 'variant_id' => $variant['id']]);
        }
    }

    return $piece;
}

function showcaseNames(string $key): array
{
    return test()->get('/')->viewData($key)->pluck('name')->all();
}

it('shows only pieces with a photograph', function () {
    showcasePiece('Caixa Redonda');
    showcasePiece('Moldura Oval', photographed: 0);
    showcasePiece('Coração de Mesa');

    expect(showcaseNames('stack'))->toBe(['Coração de Mesa', 'Caixa Redonda'])
        ->and(showcaseNames('pieces'))->toBe(['Coração de Mesa', 'Caixa Redonda']);
    $this->get('/')->assertDontSee('Moldura Oval');
});

it('leaves out a piece whose only photograph was removed', function () {
    $piece = showcasePiece('Caixa Redonda');
    $image = $this->getJson("/api/products/{$piece['id']}/images")->json('images.0.id');
    $this->deleteJson("/api/products/{$piece['id']}/images/{$image}")->assertSuccessful();

    expect(showcaseNames('pieces'))->toBe([]);
});

it('takes the five newest for the stack and the ten newest for the row', function () {
    foreach (range(1, 12) as $n) {
        showcasePiece("Peça {$n}");
    }

    expect(showcaseNames('stack'))->toBe(['Peça 12', 'Peça 11', 'Peça 10', 'Peça 9', 'Peça 8'])
        ->and(showcaseNames('pieces'))->toBe(array_map(fn ($n) => "Peça {$n}", range(12, 3)));
});

// A piece imported later can carry an earlier date; the date wins, the id breaks a tie.
it('reckons the newest by when a piece was made, then by id', function () {
    $old = showcasePiece('Antiga');
    showcasePiece('Mesmo dia A');
    showcasePiece('Mesmo dia B');
    Product::whereKey($old['id'])->update(['created_at' => now()->addDay()]);
    Product::whereKeyNot($old['id'])->update(['created_at' => now()]);

    expect(showcaseNames('pieces'))->toBe(['Antiga', 'Mesmo dia B', 'Mesmo dia A']);
});

it('shows the photograph of the first colourway that has one', function () {
    $piece = makeProduct('Bastidor Bordado', typeId: productType()['id']);
    makeVariant($piece, makeColorSet('Azul e Branco', [makeColor('Azul', '#2C5FA8')['id']]));
    $pictured = makeVariant($piece, makeColorSet('Rosa e Castanho', [makeColor('Rosa', '#D4788F')['id']]));
    created("/api/products/{$piece['id']}/images", ['url' => '/static/img/products/bastidor-nome.jpg', 'variant_id' => $pictured['id']]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('src="/static/img/products/bastidor-nome.jpg" alt="Bastidor Bordado"')
        ->toContain('Bastidor Bordado · Rosa e Castanho');
});

it('draws each card with its type\'s own icon, a guess from the name, or the default', function () {
    showcasePiece('Caixa Redonda', makeProductType('Arca', icon: 'archive'));
    showcasePiece('Coração de Mesa', makeProductType('Coração'));
    showcasePiece('Manel e Maria', makeProductType('Presépio Minhoto'));

    $this->get('/')
        ->assertSee('lucide.svg#archive', false)
        ->assertSee('lucide.svg#heart', false)
        ->assertSee('lucide.svg#gift', false);
});

it('lists up to four colourways, the pictured one first, and counts them all', function () {
    showcasePiece('Caixa Redonda', sets: 5, photographed: 0);
    $piece = Product::firstWhere('name', 'Caixa Redonda');
    $third = $piece->variants[2];
    created("/api/products/{$piece->id}/images", ['url' => SHOWCASE_PHOTO, 'variant_id' => $third->id]);

    $html = $this->get('/')->getContent();
    preg_match('/<span class="piece-card-colors">(.*?)<\/span>\s*<\/span>\s*<\/a>/s', $html, $colours);

    expect(substr_count($colours[1], 'class="piece-card-swatch"'))->toBe(4)
        ->and($colours[1])->toContain('5 cores');
    // The pill under the stack names the pictured colourway.
    expect($html)->toContain('Caixa Redonda · Caixa Redonda 3');
});

it('ignores a colour whose hex is not a colour', function () {
    $piece = makeProduct('Caixa Redonda', typeId: productType()['id']);
    $set = makeColorSet('Estranho', [makeColor('Estranho', 'red;x:y')['id'], makeColor('Ouro', 'c9a227')['id']]);
    $variant = makeVariant($piece, $set);
    created("/api/products/{$piece['id']}/images", ['url' => SHOWCASE_PHOTO, 'variant_id' => $variant['id']]);

    $this->get('/')->assertDontSee('red;x:y', false)->assertSee('style="background:#c9a227"', false);
});

it('keeps the words and the two ways in when there is nothing to show', function () {
    $this->get('/')
        ->assertSee('Artesanato com')
        ->assertSee('Ver as peças')
        ->assertDontSee('data-showcase', false)
        ->assertDontSee('data-piece-row', false);
});
