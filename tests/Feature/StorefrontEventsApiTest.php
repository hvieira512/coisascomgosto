<?php

/*
 * POST /api/storefront-events, the one public write outside /auth. Mostly about
 * what it refuses and what it quietly ignores: a counter that puts an error in a
 * shopper's console is worse than one that missed an event. Nobody signs in
 * here, so the catalogue is built with the models.
 */

use App\Http\Controllers\Api\StorefrontEventController;
use App\Models\ProductType;
use App\Models\Size;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

const STOREFRONT_EVENTS_URL = '/api/storefront-events';

function storefrontEventsSend(array $body)
{
    return test()->postJson(STOREFRONT_EVENTS_URL, $body, ['X-Requested-With' => 'fetch']);
}

/** This minute's events from $ip, under the key the throttle middleware gives its counter. */
function storefrontEventsCounted(string $ip): int
{
    return RateLimiter::attempts(md5("storefront-events{$ip}"));
}

function storefrontEventsRows(): array
{
    return DB::table('storefront_events')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
}

describe('it needs no account', function () {
    it('records a view from an anonymous visitor', function () {
        $response = storefrontEventsSend(['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']]);

        $response->assertNoContent();
        expect($response->getContent())->toBe('');
    });

    // A crawler cannot set a header outside the CORS safelist, and a cross-site
    // form cannot set one at all.
    it('requires the header', function () {
        $this->postJson(STOREFRONT_EVENTS_URL, ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']])
            ->assertForbidden();
    });
});

describe('what it refuses', function () {
    it('refuses an unknown kind with 400', function () {
        storefrontEventsSend(['kind' => 'clique'])->assertStatus(400);
    });

    // So whoever mistyped it can see the kinds without reading the source.
    it('names the kinds it takes', function () {
        expect(storefrontEventsSend(['kind' => 'clique'])->getContent())->toContain('view')->toContain('enquiry');
    });

    it('refuses a missing kind with 400', function () {
        storefrontEventsSend(['product_id' => 1])->assertStatus(400);
    });
});

describe('what it quietly ignores', function () {
    // Deleted between the page loading and this arriving: nothing to count.
    it('records nothing for an invented piece', function () {
        storefrontEventsSend(['kind' => 'view', 'product_id' => 9999])->assertNoContent();

        expect(storefrontEventsRows())->toBe([]);
    });

    // Losing the whole event would hide a client bug twice over.
    it("drops another piece's colour but keeps the enquiry", function () {
        $piece = pieceWithVariant();
        $other = pieceWithVariant('Outra peça', 'Branco e Azul');

        storefrontEventsSend(['kind' => 'enquiry', 'product_id' => $piece['product']['id'], 'variant_id' => $other['variant']['id']]);

        $rows = storefrontEventsRows();
        expect($rows)->toHaveCount(1)
            ->and($rows[0]['kind'])->toBe('enquiry')
            ->and($rows[0]['product_id'])->toBe($piece['product']['id'])
            ->and($rows[0]['variant_id'])->toBeNull();
    });

    it('drops a colour with no piece', function () {
        storefrontEventsSend(['kind' => 'enquiry', 'variant_id' => pieceWithVariant()['variant']['id']]);

        $rows = storefrontEventsRows();
        expect($rows)->toHaveCount(1)->and($rows[0]['variant_id'])->toBeNull();
    });

    it('drops an invented size', function () {
        storefrontEventsSend(['kind' => 'enquiry', 'product_id' => pieceWithVariant()['product']['id'], 'size_id' => 9999]);

        $rows = storefrontEventsRows();
        expect($rows)->toHaveCount(1)
            ->and($rows[0]['kind'])->toBe('enquiry')
            ->and($rows[0]['size_id'])->toBeNull();
    });
});

describe('what each kind stores', function () {
    // Not which page, not where from: anything more would be about a person.
    it('stores nothing at all for a visit', function () {
        storefrontEventsSend(['kind' => 'visit']);

        $rows = storefrontEventsRows();
        expect($rows)->toHaveCount(1)->and($rows[0]['kind'])->toBe('visit');
        foreach (['product_id', 'variant_id', 'size_id', 'facet', 'facet_id', 'term', 'results'] as $column) {
            expect($rows[0][$column])->toBeNull();
        }
    });

    it('stores the colour and size of an enquiry', function () {
        $piece = pieceWithVariant();
        $size = Size::orderBy('position')->first();

        storefrontEventsSend(['kind' => 'enquiry', 'product_id' => $piece['product']['id'], 'variant_id' => $piece['variant']['id'], 'size_id' => $size->id]);

        $rows = storefrontEventsRows();
        expect($rows[0]['variant_id'])->toBe($piece['variant']['id'])->and($rows[0]['size_id'])->toBe($size->id);
    });

    it('stores the normalised term and result count of a search', function () {
        storefrontEventsSend(['kind' => 'search', 'term' => '  Caixa   AZUL ', 'results' => 0]);

        $rows = storefrontEventsRows();
        expect($rows[0]['term'])->toBe('caixa azul')->and($rows[0]['results'])->toBe(0);
    });

    // Keys and ids, not words: a copy edit or a rename would split the count.
    it('stores the group key and the item id of a filter', function () {
        $type = ProductType::create(['name' => 'Caixa']);

        storefrontEventsSend(['kind' => 'filter', 'facet' => 'type_id', 'facet_id' => $type->id])->assertNoContent();

        $rows = storefrontEventsRows();
        expect([$rows[0]['facet'], $rows[0]['facet_id']])->toBe(['type_id', $type->id]);
    });

    it('drops a filter on an item that does not exist', function (array $body) {
        storefrontEventsSend(['kind' => 'filter', ...$body])->assertNoContent();

        expect(storefrontEventsRows())->toBe([]);
    })->with([
        'invented id' => [['facet' => 'collection_id', 'facet_id' => 9999]],
        'no id' => [['facet' => 'material_id']],
    ]);

    it('refuses a group the catalogue does not filter by', function () {
        storefrontEventsSend(['kind' => 'filter', 'facet' => 'Tipo', 'facet_id' => 1])->assertStatus(400);
    });
});

// A real shopper sends one view and maybe an enquiry; the limit costs them nothing.
describe('the flood', function () {
    it('refuses the event after the allowance', function () {
        $body = ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']];
        foreach (range(1, StorefrontEventController::PER_MINUTE) as $_) {
            storefrontEventsSend($body)->assertNoContent();
        }

        storefrontEventsSend($body)->assertStatus(429)->assertJsonStructure(['message']);
    });

    // Otherwise somebody who keeps knocking keeps the window full.
    it('does not count the refusals', function () {
        $body = ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']];
        foreach (range(1, StorefrontEventController::PER_MINUTE + 5) as $_) {
            storefrontEventsSend($body);
        }

        expect(storefrontEventsCounted('127.0.0.1'))->toBe(StorefrontEventController::PER_MINUTE);
    });

    it('drains on its own', function () {
        $body = ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']];
        foreach (range(1, StorefrontEventController::PER_MINUTE) as $_) {
            storefrontEventsSend($body);
        }
        storefrontEventsSend($body)->assertStatus(429);

        $this->travel(61)->seconds();

        storefrontEventsSend($body)->assertNoContent();
    });

    // The minute's allowance alone still let one address write 28,800 rows a day.
    it('refuses the event after the day\'s allowance', function () {
        $body = ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']];
        foreach (range(1, StorefrontEventController::PER_DAY) as $i) {
            storefrontEventsSend($body)->assertNoContent();
            if ($i % StorefrontEventController::PER_MINUTE === 0) {
                $this->travel(61)->seconds();
            }
        }

        storefrontEventsSend($body)->assertStatus(429);
        $this->travel(1)->days();
        storefrontEventsSend($body)->assertNoContent();
    });

    // Behind a proxy every visitor shares its address; X-Forwarded-For tells
    // them apart, but only when it comes from the proxy named in TRUSTED_PROXIES.
    it('counts each visitor behind a trusted proxy apart', function (?string $proxies, string $counted) {
        config(['trustedproxy.proxies' => $proxies]);
        $this->postJson(STOREFRONT_EVENTS_URL, ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']],
            ['X-Requested-With' => 'fetch', 'X-Forwarded-For' => '203.0.113.7'])->assertNoContent();

        expect(storefrontEventsCounted($counted))->toBe(1);
    })->with([
        'trusted' => ['127.0.0.1', '203.0.113.7'],
        'not trusted: the header is ignored' => [null, '127.0.0.1'],
    ]);

    it('does not record a refused event', function () {
        $body = ['kind' => 'view', 'product_id' => pieceWithVariant()['product']['id']];
        foreach (range(1, StorefrontEventController::PER_MINUTE + 3) as $_) {
            storefrontEventsSend($body);
        }

        expect(storefrontEventsRows())->toHaveCount(StorefrontEventController::PER_MINUTE);
    });
});

describe('the swagger document', function () {
    beforeEach(fn () => signIn());

    // No padlock: a shopper has no token.
    it('documents the endpoint as public, and its 429', function () {
        $post = $this->getJson('/api/swagger.json')->json('paths./storefront-events.post');

        expect($post['security'] ?? [])->toBe([])
            ->and($post['responses'])->toHaveKey('429');
    });
});
