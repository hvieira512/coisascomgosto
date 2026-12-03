<?php

use App\Models\ProductImage;

/*
 * Every photograph belongs to one of the product's colour sets. It used to be
 * able to belong to the product as a whole, standing in for any colour that had
 * none — which showed a shopper who picked Preto e Branco a photograph of the
 * white-and-gold piece. Uploading one is covered in UploadsTest.
 */

beforeEach(fn () => signIn());

/** A product with one colour, which is the least a photograph needs. */
function imagesPiece(): array
{
    $set = makeColorSet('White and Green', [makeColor('White')['id'], makeColor('Green')['id']]);
    $product = makeProduct('Caixa Redonda');

    return ['product' => $product, 'variant' => makeVariant($product, $set)];
}

function imagesAdd(array $piece, string $url, array $fields = []): array
{
    return attachPhoto($piece['product']['id'], $piece['variant']['id'], $url, $fields);
}

function imagesOf(array $piece): array
{
    return test()->getJson("/api/products/{$piece['product']['id']}")->json('variants.0.images');
}

describe('a photograph belongs to a colour', function () {
    it('gives a product with no photographs no tile', function () {
        $product = makeProduct('Caixa');

        $body = $this->getJson("/api/products/{$product['id']}")->json();

        // Gone from the payload too: a client reading product["images"] should
        // fail rather than see [].
        expect($body['primary_image'])->toBeNull()->and($body)->not->toHaveKey('images');
    });

    it('shows them on their colour, in position order', function () {
        $piece = imagesPiece();
        foreach ([['/static/img/products/c.jpg', 3], ['/static/img/products/a.jpg', 1], ['/static/img/products/b.jpg', 2]] as [$url, $position]) {
            imagesAdd($piece, $url, ['position' => $position]);
        }

        expect(array_column(imagesOf($piece), 'url'))->toBe(['/static/img/products/a.jpg', '/static/img/products/b.jpg', '/static/img/products/c.jpg']);
    });
});

describe('the tile the catalogue shows', function () {
    // A piece whose first colour has no photograph still gets a tile from
    // whichever colour does, not a placeholder.
    it('is the first photograph of the first photographed colour', function () {
        $piece = imagesPiece();
        makeVariant($piece['product'], makeColorSet('Sem fotografia', [makeColor('Cinza')['id']]));
        imagesAdd($piece, '/static/img/products/first.jpg', ['position' => 1]);
        imagesAdd($piece, '/static/img/products/second.jpg', ['position' => 2]);

        $body = $this->getJson("/api/products/{$piece['product']['id']}")->assertJsonPath('primary_image.url', '/static/img/products/first.jpg')->json();
        expect($body['primary_image'])->toBe($body['variants'][0]['images'][0]);
    });
});

describe('removing', function () {
    it('deletes it', function () {
        $piece = imagesPiece();
        $made = imagesAdd($piece, '/static/img/products/x.jpg');

        $this->deleteJson("/api/products/{$piece['product']['id']}/images/{$made['id']}")->assertOk();
        expect(imagesOf($piece))->toBe([]);
    });

    it('keeps another product\'s photograph out of reach', function () {
        $piece = imagesPiece();
        $second = makeProduct('Segunda');
        $image = imagesAdd($piece, '/static/img/products/x.jpg');

        $this->deleteJson("/api/products/{$second['id']}/images/{$image['id']}")->assertNotFound();
    });

    it('removes the photographs with the product', function () {
        $piece = imagesPiece();
        imagesAdd($piece, '/static/img/products/x.jpg');

        $this->deleteJson("/api/products/{$piece['product']['id']}");

        expect(ProductImage::withTrashed()->where('product_id', $piece['product']['id'])->exists())->toBeFalse();
    });

    // A photograph with no colour is the state this cutover removed.
    it('removes the photographs with their colour', function () {
        $piece = imagesPiece();
        imagesAdd($piece, '/static/img/products/x.jpg');

        $this->deleteJson("/api/products/{$piece['product']['id']}/variants/{$piece['variant']['id']}");

        expect(ProductImage::withTrashed()->where('product_id', $piece['product']['id'])->exists())->toBeFalse();
    });
});
