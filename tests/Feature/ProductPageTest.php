<?php

use App\Models\Product;
use Illuminate\Support\Facades\DB;

/*
 * The product page arrives drawn. It used to be filled in by its script after
 * an API call, and on a slow phone everything under the photograph jumped.
 */

beforeEach(function () {
    signIn();

    $this->wood = makeMaterial('Madeira');
    $this->filigree = makeCollection('Filigrana');
    $this->type = makeProductType('Caixa');
    $this->piece = makeProduct('Caixa Redonda', 'Com a filigrana na tampa.', $this->type['id'], [$this->wood['id'], makeMaterial('Tecido')['id']]);
    makeVariant($this->piece, makeColorSet('Branco e Dourado', [makeColor('Branco', '#FFFFFF')['id']], [$this->filigree['id']]));
    makeVariant($this->piece, makeColorSet('Azul e Branco', [makeColor('Azul', '#2C5FA8')['id']]));

    $size = array_values(sizes())[0];
    Product::find($this->piece['id'])->sizes()->sync([$size['id']]);
    $this->size = $size;
});

it('draws the facts on the server', function () {
    $this->get("/products/{$this->piece['id']}")->assertOk()
        ->assertSee('<h1 class="store-heading" id="product-name">Caixa Redonda</h1>', false)
        ->assertSee('1 tamanho · 2 conjuntos de cores · Preço sob consulta')
        ->assertSee('Com a filigrana na tampa.');
});

// The page composes itself and the footer, and both want the shop's details.
it('reads the shop\'s details once', function () {
    DB::enableQueryLog();

    $this->get("/products/{$this->piece['id']}")->assertOk();

    expect(collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], '`contacts`')))->toHaveCount(1);
});

// Under the name: what the piece is and is made of, each a link into the catalogue filtered by it.
describe('what the piece is', function () {
    it('names the type and the materials under the name, as links to the catalogue', function () {
        $html = $this->get("/products/{$this->piece['id']}")
            ->assertSeeInOrder(['id="product-name"', 'class="product-meta"', 'Com a filigrana na tampa.'], false)
            ->assertSee("<a href=\"/products?type_id={$this->type['id']}\">Caixa</a>", false)
            ->assertSee("<a href=\"/products?material_id={$this->wood['id']}\">Madeira</a> e <a", false)
            ->getContent();

        expect($html)->toMatch('#/products\?material_id=\d+">tecido</a>#')
            ->not->toContain('piece-facts')->not->toContain('Sobre a peça');
    });

    it('adds the base size when the piece has one', function () {
        Product::find($this->piece['id'])->update(['default_size_id' => $this->size['id']]);

        $this->get("/products/{$this->piece['id']}")->assertSee("Tamanho base {$this->size['name']}");
    });

    it('leaves out what the piece does not have', function () {
        $bare = makeProduct('Peça Simples', '', $this->type['id'], []);

        $this->get("/products/{$bare['id']}")->assertSee("/products?type_id={$this->type['id']}", false)
            ->assertDontSee('material_id')->assertDontSee('Tamanho base')->assertDontSee('id="product-details"', false);
    });
});

it('draws the colour sets and sizes as radios, the first colour chosen', function () {
    $html = $this->get("/products/{$this->piece['id']}")->getContent();

    expect(substr_count($html, 'name="color-set"'))->toBe(2)
        ->and(substr_count($html, 'name="size"'))->toBe(1)
        ->and($html)->toMatch('/value="0"\s+checked/')
        ->and($html)->toContain('id="variant-chosen">· Branco e Dourado');
});

it('hands the script the piece it drew', function () {
    $html = $this->get("/products/{$this->piece['id']}")->getContent();
    preg_match('#<script type="application/json" id="product-data">(.*?)</script>#s', $html, $match);

    expect(json_decode($match[1], true))->toMatchArray(['id' => $this->piece['id'], 'name' => 'Caixa Redonda']);
});

it('keeps a closing tag in a name from ending the data early', function () {
    $piece = makeProduct('Caixa </script><b>x</b>');
    makeVariant($piece);

    $html = $this->get("/products/{$piece['id']}")->getContent();

    expect($html)->not->toContain('</script><b>x</b>');
});

describe('a link copied in a colour', function () {
    it('opens in that colour', function () {
        $blue = collect($this->getJson("/api/products/{$this->piece['id']}")->json('variants'))->last();

        $html = $this->get("/products/{$this->piece['id']}?cor={$blue['id']}")->getContent();

        expect($html)->toMatch('/value="1"\s+checked/')
            ->and($html)->toContain('id="variant-chosen">· Azul e Branco');
    });

    // Another piece's colour, or a stale one, is no reason to fail the page.
    it('opens in the first colour when the colour is not this piece\'s', function () {
        expect($this->get("/products/{$this->piece['id']}?cor=999999")->assertOk()->getContent())
            ->toContain('id="variant-chosen">· Branco e Dourado');
    });
});

describe('more from the same collection', function () {
    function photographedIn(string $name, array $collection): array
    {
        $piece = makeProduct($name);
        $variant = makeVariant($piece, makeColorSet("{$name} cores", [makeColor("{$name} cor", '#C9A227')['id']], [$collection['id']]));
        test()->post("/api/products/{$piece['id']}/images/upload", ['variant_id' => $variant['id'], 'file' => photo()], ['Accept' => 'application/json'])->assertCreated();

        return $piece;
    }

    it('shows the collection\'s other photographed pieces, and the way to all of them', function () {
        $frame = photographedIn('Moldura Filigrana', $this->filigree);
        makeVariant(makeProduct('Sem Fotografia'), makeColorSet('Sem cores', null, [$this->filigree['id']]));

        $this->get("/products/{$this->piece['id']}")
            ->assertSee('Coleção Filigrana')
            ->assertSee("href=\"/products/{$frame['id']}\"", false)
            ->assertSee("href=\"/products?collection_id={$this->filigree['id']}\"", false)
            ->assertDontSee('Sem Fotografia')
            ->assertDontSee("class=\"piece-card\" href=\"/products/{$this->piece['id']}\"", false);
    });

    it('stops at four', function () {
        foreach (range(1, 5) as $n) {
            photographedIn("Peça {$n}", $this->filigree);
        }

        expect(substr_count($this->get("/products/{$this->piece['id']}")->getContent(), 'class="piece-card"'))->toBe(4);
    });

    it('is left out when the collection has nothing else', function () {
        $this->get("/products/{$this->piece['id']}")->assertDontSee('Mais da mesma coleção');
    });

    it('draws no pills for one collection', function () {
        photographedIn('Moldura Filigrana', $this->filigree);

        $this->get("/products/{$this->piece['id']}")->assertSee('Coleção Filigrana')->assertDontSee('alongside-pills', false);
    });

    // It used to show the first collection only.
    it('gives each of the piece\'s collections a pill, the first one shown', function () {
        $embroidery = makeCollection('Bordados');
        makeVariant($this->piece, makeColorSet('Vermelho', [makeColor('Vermelho', '#B22222')['id']], [$embroidery['id']]));
        $frame = photographedIn('Moldura Filigrana', $this->filigree);
        $hoop = photographedIn('Bastidor Bordado', $embroidery);

        $html = $this->get("/products/{$this->piece['id']}")
            ->assertSee('Coleções da peça')
            ->assertSeeInOrder(['>Bordados</button>', '>Filigrana</button>'], false)
            ->assertSee("href=\"/products/{$frame['id']}\"", false)
            ->assertSee("href=\"/products/{$hoop['id']}\"", false)
            ->getContent();

        expect($html)->toContain("<div class=\"tab-pane active\" id=\"alongside-{$embroidery['id']}\"")
            ->toContain("<div class=\"tab-pane\" id=\"alongside-{$this->filigree['id']}\"");
    });
});
