<?php

use App\Models\ColorSet;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => signIn());

// Types are flat: the family is the type, the shape is the piece's name.
describe('product types', function () {
    it('creates one', function () {
        $this->postJson('/api/product-types/', ['name' => 'Caixa'])->assertCreated()->assertJsonPath('name', 'Caixa');
    });

    it('has no hierarchy fields', function () {
        $body = $this->getJson('/api/product-types/'.makeProductType('Caixa')['id'])->json();

        expect($body)->not->toHaveKey('parent_id')->not->toHaveKey('sub_types');
    });

    it('ignores a parent_id in the payload', function () {
        $parent = makeProductType('Caixa');

        $response = $this->postJson('/api/product-types/', ['name' => 'Caixa redonda', 'parent_id' => $parent['id']])->assertCreated();
        expect($response->json())->not->toHaveKey('parent_id');
    });

    it('refuses a name already taken with 409', function () {
        makeProductType('Caixa');

        $this->postJson('/api/product-types/', ['name' => 'Caixa'])->assertStatus(409);
    });

    it('refuses a rename onto a taken name with 409', function () {
        makeProductType('Caixa');
        $other = makeProductType('Moldura');

        $this->putJson("/api/product-types/{$other['id']}", ['name' => 'Caixa'])->assertStatus(409);
    });

    it('searches by name', function () {
        makeProductType('Caixa');
        makeProductType('Moldura');

        expect($this->getJson('/api/product-types/?q=Mold')->json('product_types.*.name'))->toBe(['Moldura']);
    });

    it('deletes', function () {
        $made = makeProductType('Caixa');

        $this->deleteJson("/api/product-types/{$made['id']}")->assertOk();
        $this->getJson("/api/product-types/{$made['id']}")->assertNotFound();
    });

    // type_id is NOT NULL, so there is no unfiled state to move the piece into:
    // refusing beats destroying it.
    it('refuses to delete a type still in use with 409', function () {
        $brush = makeProductType('Hairbrush');
        $product = makeProduct('Escova', typeId: $brush['id']);

        $message = $this->deleteJson("/api/product-types/{$brush['id']}")->assertStatus(409)->json('message');
        expect($message)->toContain('1 product');

        $this->getJson("/api/product-types/{$brush['id']}")->assertOk();
        $this->getJson("/api/products/{$product['id']}")->assertOk();
    });

    it('names the number of products in the refusal', function () {
        $brush = makeProductType('Escova de cabelo');
        makeProduct('Escova A', typeId: $brush['id']);
        makeProduct('Escova B', typeId: $brush['id']);

        expect($this->deleteJson("/api/product-types/{$brush['id']}")->json('message'))->toContain('2 products still use');
    });

    it('answers 404 for an unknown id', function () {
        $this->getJson('/api/product-types/9999')->assertNotFound();
    });

    it('refuses nonsense paging with 400', function (string $query) {
        $this->getJson("/api/product-types/{$query}")->assertStatus(400);
    })->with(['?page=abc', '?limit=0']);
});

function typeCoverPhotograph(Product $product, string $colour, array $image): void
{
    $set = ColorSet::firstOrCreate(['name' => $colour]);
    $variant = ProductVariant::firstOrCreate(['product_id' => $product->id, 'color_set_id' => $set->id]);
    ProductImage::create(['product_id' => $product->id, 'variant_id' => $variant->id] + $image + ['position' => 0]);
}

// The landing page's type cards. A type with nothing photographed gets no cover
// and falls back to its icon.
describe('product type covers', function () {
    it('takes the first photograph of the earliest piece', function () {
        $box = ProductType::create(['name' => 'Caixa']);
        $first = Product::create(['type_id' => $box->id, 'name' => 'Caixa alta', 'description' => '']);
        $second = Product::create(['type_id' => $box->id, 'name' => 'Caixa baixa', 'description' => '']);

        typeCoverPhotograph($second, 'Azul', ['url' => '/second.jpg']);
        typeCoverPhotograph($first, 'Branco', ['url' => '/late.jpg', 'position' => 3]);
        typeCoverPhotograph($first, 'Branco', ['url' => '/cover.jpg', 'alt' => 'Uma caixa', 'position' => 1]);

        expect(ProductType::covers([$box->id]))->toBe([$box->id => ['url' => '/cover.jpg', 'alt' => 'Uma caixa']]);
    });

    it("falls back to the piece's name for the alt", function () {
        $box = ProductType::create(['name' => 'Caixa']);
        typeCoverPhotograph(Product::create(['type_id' => $box->id, 'name' => 'Caixa de joias', 'description' => '']), 'Branco', ['url' => '/x.jpg']);

        expect(ProductType::covers([$box->id])[$box->id]['alt'])->toBe('Caixa de joias');
    });

    it('leaves out a type with no photographs', function () {
        $box = ProductType::create(['name' => 'Caixa']);
        Product::create(['type_id' => $box->id, 'name' => 'Caixa de joias', 'description' => '']);

        expect(ProductType::covers([$box->id]))->toBe([]);
    });

    it('asks nothing of the database for no types', function () {
        DB::enableQueryLog();

        expect(ProductType::covers([]))->toBe([])
            ->and(DB::getQueryLog())->toBe([]);
    });
});
