<?php

/*
 * The NOVO badge: a piece taken in during the last Product::NEW_DAYS days.
 */

use App\Models\Product;
use Illuminate\Support\Facades\DB;

function newPieceAged(array $product, int $days): void
{
    DB::table('products')->where('id', $product['id'])->update(['created_at' => now()->subDays($days)]);
}

beforeEach(function () {
    signIn();
    $this->old = makeProduct('Caixa Antiga');
    newPieceAged($this->old, Product::NEW_DAYS + 1);
    $this->fresh = makeProduct('Caixa Nova');
    newPieceAged($this->fresh, Product::NEW_DAYS - 1);
});

it('marks a piece from the last 30 days new, and an older one not', function () {
    expect($this->getJson("/api/products/{$this->fresh['id']}")->json('is_new'))->toBeTrue()
        ->and($this->getJson("/api/products/{$this->old['id']}")->json('is_new'))->toBeFalse();
});

it('wears the badge on its page, and only when new', function () {
    $this->get("/products/{$this->fresh['id']}")->assertOk()->assertSee('<span class="badge-new mb-2">Novo</span>', false);
    $this->get("/products/{$this->old['id']}")->assertOk()->assertDontSee('badge-new', false);
});
