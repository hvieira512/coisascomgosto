<?php

/*
 * GET /api/analytics/overview. The window arithmetic is the part worth testing:
 * everything on the page is "this period against the one before it", and an
 * off-by-one at either boundary would show the owners a rise that was a fall.
 * Events are inserted with explicit timestamps so a test can put one nine days ago.
 */

const ANALYTICS_URL = '/api/analytics/overview';

describe('who may read it', function () {
    it('refuses a stranger', function () {
        $this->getJson(ANALYTICS_URL)->assertUnauthorized();
    });

    it('answers the owners', function () {
        signIn();

        $this->getJson(ANALYTICS_URL)->assertOk();
    });
});

describe('the window', function () {
    beforeEach(fn () => signIn());

    it('defaults to a week', function () {
        expect($this->getJson(ANALYTICS_URL)->json('window.days'))->toBe(7);
    });

    it('takes the days asked for', function () {
        expect($this->getJson(ANALYTICS_URL.'?days=30')->json('window.days'))->toBe(30);
    });

    // A hand-typed ?days=14 is a reasonable question, and 0 or 9999 still has
    // to mean something.
    it('is clamped rather than refused', function (int $asked, int $expected) {
        $this->getJson(ANALYTICS_URL."?days={$asked}")->assertOk()->assertJsonPath('window.days', $expected);
    })->with([[0, 1], [-5, 1], [9999, 365]]);

    it('falls back to the default on nonsense', function () {
        expect($this->getJson(ANALYTICS_URL.'?days=abc')->json('window.days'))->toBe(7);
    });

    it('does not count events outside it', function () {
        $id = pieceWithVariant()['product']['id'];
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('view', 9, ['product_id' => $id]);

        expect($this->getJson(ANALYTICS_URL.'?days=7')->json('totals.views'))->toBe(1);
    });

    it('compares against the window before it', function () {
        $id = pieceWithVariant()['product']['id'];
        foreach ([1, 9, 10] as $daysAgo) {
            recordEvent('view', $daysAgo, ['product_id' => $id]);
        }

        $body = $this->getJson(ANALYTICS_URL.'?days=7')->json();

        expect($body['totals']['views'])->toBe(1)->and($body['previous']['views'])->toBe(2);
    });

    // An event counted in both would show as a rise and a fall at once.
    it('does not overlap the previous window', function () {
        $id = pieceWithVariant()['product']['id'];
        foreach (range(0, 13) as $daysAgo) {
            recordEvent('view', $daysAgo, ['product_id' => $id]);
        }

        $body = $this->getJson(ANALYTICS_URL.'?days=7')->json();

        expect($body['totals']['views'] + $body['previous']['views'])->toBe(14);
    });

    // A quiet week and a week before recording began are different things.
    it('says counting began at the first event ever, not the window', function () {
        recordEvent('view', 200, ['product_id' => pieceWithVariant()['product']['id']]);

        $body = $this->getJson(ANALYTICS_URL.'?days=7')->json();

        expect($body['totals']['views'])->toBe(0)->and($body['window']['counting_since'])->not->toBeNull();
    });

    it('says counting has not begun before anything is recorded', function () {
        expect($this->getJson(ANALYTICS_URL)->json('window.counting_since'))->toBeNull();
    });
});

describe('the totals', function () {
    beforeEach(fn () => signIn());

    it('counts each kind separately', function () {
        $id = pieceWithVariant()['product']['id'];
        recordEvent('visit');
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('enquiry', 0, ['product_id' => $id]);
        recordEvent('search', 0, ['term' => 'caixa', 'results' => 3]);
        recordEvent('filter', 0, ['facet' => 'type_id', 'facet_id' => 1]);

        $totals = $this->getJson(ANALYTICS_URL)->json('totals');

        expect($totals['visits'])->toBe(1)
            ->and($totals['views'])->toBe(2)
            ->and($totals['enquiries'])->toBe(1)
            ->and($totals['searches'])->toBe(1);
    });

    it('counts visits, the denominator for everything else', function () {
        foreach (range(1, 5) as $_) {
            recordEvent('visit');
        }
        recordEvent('view', 0, ['product_id' => pieceWithVariant()['product']['id']]);

        $totals = $this->getJson(ANALYTICS_URL)->json('totals');

        expect($totals['visits'])->toBe(5)->and($totals['views'])->toBe(1);
    });

    it('counts distinct pieces, not views', function () {
        $id = pieceWithVariant()['product']['id'];
        $other = makeProduct('Moldura Oval');
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('view', 0, ['product_id' => $other['id']]);

        $totals = $this->getJson(ANALYTICS_URL)->json('totals');

        expect($totals['views'])->toBe(3)->and($totals['pieces'])->toBe(2);
    });

    // SUM() over no rows is NULL, and the page has to print a number.
    it('answers zeros, not nulls, for an empty window', function () {
        expect($this->getJson(ANALYTICS_URL)->json('totals'))
            ->toBe(['visits' => 0, 'views' => 0, 'pieces' => 0, 'enquiries' => 0, 'searches' => 0]);
    });
});

describe('the daily series', function () {
    beforeEach(fn () => signIn());

    it('has one value per day in the window', function () {
        recordEvent('view', 0, ['product_id' => pieceWithVariant()['product']['id']]);

        $daily = $this->getJson(ANALYTICS_URL.'?days=30')->json('daily');

        foreach (['visits', 'views', 'pieces', 'enquiries', 'searches'] as $key) {
            expect($daily[$key])->toHaveCount(30);
        }
    });

    // SQL only returns days that have rows; a line drawn straight across a
    // silent week claims the week was busy.
    it('fills silent days with zeros and ends on today', function () {
        $id = pieceWithVariant()['product']['id'];
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('view', 0, ['product_id' => $id]);

        expect($this->getJson(ANALYTICS_URL.'?days=7')->json('daily.views'))->toBe([0, 0, 0, 0, 0, 0, 2]);
    });

    it('puts an older day in its own place', function () {
        recordEvent('view', 3, ['product_id' => pieceWithVariant()['product']['id']]);

        expect($this->getJson(ANALYTICS_URL.'?days=7')->json('daily.views'))->toBe([0, 0, 0, 1, 0, 0, 0]);
    });

    it('adds up to the total', function () {
        $id = pieceWithVariant()['product']['id'];
        foreach ([0, 1, 1, 5] as $daysAgo) {
            recordEvent('view', $daysAgo, ['product_id' => $id]);
        }

        $body = $this->getJson(ANALYTICS_URL.'?days=7')->json();

        expect(array_sum($body['daily']['views']))->toBe(4)->and($body['totals']['views'])->toBe(4);
    });

    it('is a row of zeros when nothing is recorded', function () {
        expect($this->getJson(ANALYTICS_URL.'?days=7')->json('daily.views'))->toBe(array_fill(0, 7, 0));
    });
});

describe('the most viewed', function () {
    beforeEach(fn () => signIn());

    it('carries the name and both counts', function () {
        $id = pieceWithVariant()['product']['id'];
        recordEvent('view', 0, ['product_id' => $id]);
        recordEvent('enquiry', 0, ['product_id' => $id]);

        $rows = $this->getJson(ANALYTICS_URL)->json('top_products');

        expect($rows)->toHaveCount(1)
            ->and($rows[0]['name'])->toBe('Caixa Redonda')
            ->and([$rows[0]['views'], $rows[0]['enquiries']])->toBe([1, 1]);
    });

    it('is ordered by views', function () {
        $id = pieceWithVariant()['product']['id'];
        $quiet = makeProduct('Moldura Oval');
        recordEvent('view', 0, ['product_id' => $quiet['id']]);
        foreach (range(1, 3) as $_) {
            recordEvent('view', 0, ['product_id' => $id]);
        }

        expect($this->getJson(ANALYTICS_URL)->json('top_products.*.name'))->toBe(['Caixa Redonda', 'Moldura Oval']);
    });

    // An enquiry from a shared link: zero views and a question is worth seeing.
    it('keeps a piece asked about but never opened', function () {
        recordEvent('enquiry', 0, ['product_id' => pieceWithVariant()['product']['id']]);

        $rows = $this->getJson(ANALYTICS_URL)->json('top_products');

        expect($rows)->toHaveCount(1)->and([$rows[0]['views'], $rows[0]['enquiries']])->toBe([0, 1]);
    });

    // Cleaning up old pieces must not read as traffic that never happened.
    it('keeps a deleted piece counted, under the name it had', function () {
        $id = pieceWithVariant()['product']['id'];
        foreach (['view', 'enquiry'] as $kind) {
            $this->postJson('/api/storefront-events/', ['kind' => $kind, 'product_id' => $id], ['X-Requested-With' => 'fetch'])->assertNoContent();
        }

        $this->deleteJson("/api/products/{$id}")->assertOk();

        $overview = $this->getJson(ANALYTICS_URL)->json();
        expect($overview['totals'])->toMatchArray(['views' => 1, 'pieces' => 1, 'enquiries' => 1])
            ->and($overview['top_products'])->toBe([[
                'id' => null, 'name' => 'Caixa Redonda', 'removed' => true, 'views' => 1, 'enquiries' => 1,
                'primary_image' => null, 'type' => null,
            ]]);
    });

    // The home page draws each row's picture from this, rather than asking for every piece again.
    it('carries the picture the products list shows, or the drawing its type lends', function () {
        $photographed = pieceWithVariant();
        $id = $photographed['product']['id'];
        $this->postJson("/api/products/{$id}/images", ['variant_id' => $photographed['variant']['id'], 'url' => '/static/img/caixa.jpg'])
            ->assertCreated();
        $plain = makeProduct('Coração de Viana', typeId: makeProductType('Coração')['id']);
        foreach ([$id, $id, $plain['id']] as $piece) {
            recordEvent('view', 0, ['product_id' => $piece]);
        }

        $rows = $this->getJson(ANALYTICS_URL)->json('top_products');

        expect($rows[0]['primary_image'])->toBe(['url' => '/static/img/caixa.jpg'])
            ->and($this->getJson("/api/products/{$id}")->json('primary_image.url'))->toBe('/static/img/caixa.jpg')
            ->and($rows[1]['primary_image'])->toBeNull()
            ->and($rows[1]['type'])->toBe(['icon' => 'heart']);
    });
});

describe('what people ask for', function () {
    beforeEach(fn () => signIn());

    it('groups enquiries by colour', function () {
        $piece = pieceWithVariant();
        foreach (range(1, 2) as $_) {
            recordEvent('enquiry', 0, ['product_id' => $piece['product']['id'], 'variant_id' => $piece['variant']['id']]);
        }

        $rows = $this->getJson(ANALYTICS_URL)->json('top_color_sets');

        expect($rows)->toHaveCount(1)
            ->and($rows[0]['name'])->toBe('Preto e Dourado')
            ->and($rows[0]['enquiries'])->toBe(2);
    });

    it('does not count an enquiry with no colour as a colour anybody asked for', function () {
        recordEvent('enquiry', 0, ['product_id' => pieceWithVariant()['product']['id']]);

        expect($this->getJson(ANALYTICS_URL)->json('top_color_sets'))->toBe([]);
    });
});

// Hugo does not want to read what people searched for, so the overview never
// answers it; the terms are still recorded and counted.
describe('searches', function () {
    beforeEach(fn () => signIn());

    it('leaves the words out of the answer', function () {
        recordEvent('search', 0, ['term' => 'tabuleiro de queijos', 'results' => 0]);

        $response = $this->getJson(ANALYTICS_URL);

        expect($response->json())->not->toHaveKey('empty_searches')
            ->and($response->getContent())->not->toContain('tabuleiro');
    });

    it('still counts them', function () {
        recordEvent('search', 0, ['term' => 'tabuleiro de queijos', 'results' => 0]);

        expect($this->getJson(ANALYTICS_URL)->json('totals.searches'))->toBe(1);
    });
});

describe('the filters used', function () {
    beforeEach(fn () => signIn());

    it('groups them by group and item, in the owners\' words', function () {
        $type = makeProductType('Caixa')['id'];
        recordEvent('filter', 0, ['facet' => 'type_id', 'facet_id' => $type]);
        recordEvent('filter', 0, ['facet' => 'type_id', 'facet_id' => $type]);
        recordEvent('filter', 0, ['facet' => 'collection_id', 'facet_id' => makeCollection('Filigrana')['id']]);

        $rows = $this->getJson(ANALYTICS_URL)->json('top_filters');

        expect($rows[0])->toBe(['facet' => 'Tipo', 'label' => 'Caixa', 'count' => 2])
            ->and($rows)->toContain(['facet' => 'Coleção', 'label' => 'Filigrana', 'count' => 1]);
    });

    // A rename used to split the count in two.
    it('names an item as it is called now', function () {
        $material = makeMaterial('Madeira')['id'];
        recordEvent('filter', 0, ['facet' => 'material_id', 'facet_id' => $material]);
        $this->putJson("/api/materials/{$material}", ['name' => 'Madeira de pinho'])->assertOk();
        recordEvent('filter', 0, ['facet' => 'material_id', 'facet_id' => $material]);

        expect($this->getJson(ANALYTICS_URL)->json('top_filters'))->toBe([['facet' => 'Material', 'label' => 'Madeira de pinho', 'count' => 2]]);
    });

    it('leaves out an item deleted since', function () {
        recordEvent('filter', 0, ['facet' => 'collection_id', 'facet_id' => 9999]);

        expect($this->getJson(ANALYTICS_URL)->json('top_filters'))->toBe([]);
    });
});

describe('the catalogue line', function () {
    beforeEach(fn () => signIn());

    it('rides along so the page costs one request', function () {
        pieceWithVariant();

        $catalogue = $this->getJson(ANALYTICS_URL)->json('catalogue');

        expect($catalogue['products'])->toBe(1)
            ->and($catalogue['color_sets'])->toBe(1)
            ->and($catalogue['colors'])->toBeGreaterThanOrEqual(1)
            ->and($catalogue['collections'])->toBe(0);
    });

    // Every window reaches back before the only piece was dated, so the answer
    // is "cannot say" rather than "one new piece".
    it('leaves pieces added out until the dates mean something', function () {
        pieceWithVariant();

        expect($this->getJson(ANALYTICS_URL)->json('catalogue.added'))->toBeNull();
    });
});
