<?php

use App\Http\Middleware\EndRevokedSession;
use App\Models\Color;
use App\Models\ColorSet;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Pest\Browser\Playwright\Page;
use Pest\Browser\Playwright\Playwright;
use Tests\BrowserTestCase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(BrowserTestCase::class)->in('Browser', 'Appearance');

/*
 * How long a browser test waits for the page to do something. Five seconds
 * is plenty on a laptop and not on a CI runner, where the server, MySQL and
 * Chromium share two cores: there, pages that render from the API took longer
 * than that and whole files failed on timeouts.
 */
const BROWSER_WAIT_SECONDS = 20;
Playwright::setTimeout(BROWSER_WAIT_SECONDS * 1000);

/**
 * Poll a JavaScript expression (or arrow function) on the page until it is
 * truthy. The plugin's own waitFor* helpers build the request but never send
 * it, so this polls. `visible(selector)` is in scope, and an expression that
 * throws, say on an element not drawn yet, counts as not yet.
 */
function waitUntil($page, string $js)
{
    $poll = '(() => { const visible = (selector) => !!document.querySelector(selector)?.checkVisibility({ visibilityProperty: true });'
        ." try { const v = ({$js}); return !!(typeof v === 'function' ? v() : v); } catch (e) { return false; } })()";
    $until = microtime(true) + BROWSER_WAIT_SECONDS;
    while (! $page->script($poll) && microtime(true) < $until) {
        $page->wait(0.05);
    }
    if ($page->script($poll)) {
        return $page;
    }

    // What the page had to say for itself: a script that failed is the usual reason.
    $said = array_map(fn (array $entry) => $entry['message'], [...pageOf($page)->javaScriptErrors(), ...pageOf($page)->consoleLogs()]);
    expect(false)->toBeTrue("timed out waiting for: {$js}\nconsole: ".(implode("\n", $said) ?: '(quiet)'));
}

/** The Playwright page behind the plugin's wrapper, for what the wrapper does not expose. */
function pageOf($page): Page
{
    return (fn () => $this->page)->call($page);
}

/** Where an element is drawn, or null when it is not rendered at all. */
function box($page, string $selector): ?array
{
    return $page->script("(() => { const el = document.querySelector('{$selector}'); if (!el.getClientRects().length) return null; const b = el.getBoundingClientRect(); return {x: b.x, y: b.y, width: b.width, height: b.height}; })()");
}

/** What the storefront sends: no account, but the header core/api.js puts on every request. */
function storefrontEventsSend(array $body)
{
    return test()->postJson('/api/storefront-events', $body, ['X-Requested-With' => 'fetch']);
}

function storefrontEventsRows(): array
{
    return DB::table('storefront_events')->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
}

/** A storefront event, as if it had happened $daysAgo. */
function recordEvent(string $kind, int $daysAgo = 0, array $fields = []): void
{
    DB::table('storefront_events')->insert(['kind' => $kind, 'created_at' => DB::raw("NOW() - INTERVAL {$daysAgo} DAY")] + $fields);
}

/**
 * A piece offered in one colour set, written straight to the tables so it
 * needs no account: the storefront-event tests send no session.
 */
function pieceWithVariant(string $name = 'Caixa Redonda', string $setName = 'Preto e Dourado'): array
{
    $type = ProductType::firstOrCreate(['name' => 'Tipo de teste']);
    $product = Product::create(['type_id' => $type->id, 'name' => $name, 'description' => '']);
    $set = ColorSet::create(['name' => $setName]);
    $set->colors()->attach(Color::firstOrCreate(['name' => 'Preto'])->id);
    $variant = ProductVariant::create(['product_id' => $product->id, 'color_set_id' => $set->id]);

    return ['product' => $product->only('id', 'name'), 'variant' => $variant->only('id', 'color_set_id')];
}

/** An event, written straight to the table: the home page's tests need no account. */
function makeEvent(string $name = 'Mercado de Natal', string $startsOn = '2025-12-06', ?string $endsOn = null, array $fields = []): Event
{
    return Event::create(['name' => $name, 'starts_on' => $startsOn, 'ends_on' => $endsOn, ...$fields]);
}

/** The Romaria every August from 2016 to 2026, bar 2020. */
function romaria(): void
{
    $numerals = [2016 => 'XIV', 2017 => 'XV', 2018 => 'XVI', 2019 => 'XVII', 2021 => 'XIX', 2022 => 'XX',
        2023 => 'XXI', 2024 => 'XXII', 2025 => 'XXIII', 2026 => 'XXIV'];
    foreach ($numerals as $year => $numeral) {
        makeEvent("{$numeral} Exposição/Feira de Artesanato da Romaria d'Agonia", "{$year}-08-07", "{$year}-08-23",
            ['location' => 'Jardim Público, Viana do Castelo']);
    }
}

/**
 * A photograph of one of a piece's colours, already in place at $url. Written
 * straight to the table: the API only takes an upload.
 */
function attachPhoto(int $productId, int $variantId, string $url = '/static/img/caixa.jpg', array $fields = []): array
{
    return ProductImage::create(['product_id' => $productId, 'variant_id' => $variantId, 'url' => $url] + $fields)->refresh()->toArray();
}

/*
 * Builders that go through the API, as the dashboard does, so a test reads as
 * the owners using the shop. Each asserts its own 201: a fixture that silently
 * failed would make the test after it fail for the wrong reason.
 */

/** An account, made directly: the tests of registration itself use the API. */
function makeUser(string $username = 'alice', string $password = 'Passw0rd!', ?string $email = null): User
{
    return User::create([
        'username' => $username,
        'email' => $email ?? "{$username}@example.com",
        'password' => Hash::make($password),
    ]);
}

/**
 * Signed in by session, with the header core/api.js puts on every request —
 * the dashboard behaving normally. Tests of the guard itself leave it off.
 */
function signIn(?User $user = null): User
{
    $user ??= makeUser('tokenuser');
    test()->actingAs($user)->withHeader('X-Requested-With', 'fetch');
    session()->put(EndRevokedSession::KEY, $user->token_version);

    return $user;
}

/** The token pair an API client gets from /auth/login. */
function tokens(string $username = 'apiclient'): array
{
    makeUser($username);

    return test()->postJson('/api/auth/login', ['username' => $username, 'password' => 'Passw0rd!'])
        ->assertOk()->json();
}

/**
 * The token pair alone. Login also signs the test client in by session, which
 * would pass every guard on its own, so the session is dropped again.
 */
function bearerTokens(string $username = 'apiclient'): array
{
    $pair = tokens($username);
    auth()->logout();
    test()->getJson('/api/auth/me')->assertUnauthorized();

    return $pair;
}

/** Reads that need an account, unlike the catalogue's. `{id}` is an account that exists. */
const GUARDED_READS = ['/api/users/', '/api/users/{id}', '/api/contacts/', '/api/auth/me'];

function created(string $uri, array $payload): array
{
    return test()->postJson($uri, $payload)->assertCreated()->json();
}

function makeMaterial(string $name = 'Madeira'): array
{
    return created('/api/materials/', ['name' => $name]);
}

function makeColor(string $name = 'White', ?string $hex = null): array
{
    return created('/api/colors/', array_filter(['name' => $name, 'hex' => $hex]));
}

function makeCollection(string $name = 'Barra da Saia', ?string $description = null): array
{
    return created('/api/collections/', array_filter(['name' => $name, 'description' => $description]));
}

/** `$collectionIds` is a list: a set may appear in several collections, or in none. */
function makeColorSet(string $name = 'White and Green', ?array $colorIds = null, array $collectionIds = []): array
{
    $payload = ['name' => $name, 'color_ids' => $colorIds ?? [makeColor("{$name} filler")['id']]];
    if ($collectionIds) {
        $payload['collection_ids'] = $collectionIds;
    }

    return created('/api/color-sets/', $payload);
}

function makeProductType(string $name = 'Coracao', ?string $description = null, ?string $icon = null): array
{
    return created('/api/product-types/', array_filter(['name' => $name, 'description' => $description, 'icon' => $icon]));
}

/**
 * A ready-made type, for products built by hand. Not a real domain name:
 * utf8mb4_unicode_ci is accent-insensitive, so "Coracao" would collide with a
 * test creating "Coração".
 */
function productType(): array
{
    $type = ProductType::firstWhere('name', 'Tipo de teste');

    return $type ? test()->getJson("/api/product-types/{$type->id}")->json() : makeProductType('Tipo de teste');
}

function makeProduct(string $name = 'Vinho', string $description = 'Tinto', ?int $typeId = null, ?array $materialIds = null, ?int $defaultSizeId = null): array
{
    return created('/api/products/', array_filter([
        'name' => $name,
        'description' => $description,
        'type_id' => $typeId ?? productType()['id'],
        'material_ids' => $materialIds,
        'default_size_id' => $defaultSizeId,
    ], fn ($v) => $v !== null));
}

/** Offer $product in a colour set, and return the variant. */
function makeVariant(array $product, ?array $colorSet = null): array
{
    $colorSet ??= makeColorSet("Cor de {$product['name']}", [makeColor("Cor de {$product['name']} tom")['id']]);

    return created("/api/products/{$product['id']}/variants", ['color_set_id' => $colorSet['id']]);
}

/**
 * Put a piece in a collection the only way there is: offer it in a colour set
 * the collection gathers.
 */
function putInCollection(array $product, array $collection, ?string $setName = null): array
{
    $name = $setName ?? "Cor de {$product['name']}";
    $set = makeColorSet($name, [makeColor("{$name} tom")['id']], [$collection['id']]);
    makeVariant($product, $set);

    return $set;
}

/**
 * The README's worked example: a "Caixa Redonda" in the Barra da Saia
 * collection, offered in four colour sets.
 */
function makeRoundBox(): array
{
    $collection = makeCollection('Barra da Saia');
    $colors = [];
    foreach (['White', 'Green', 'Red', 'Blue', 'Gray'] as $name) {
        $colors[$name] = makeColor($name)['id'];
    }
    $pairs = [
        'White and Green' => ['White', 'Green'],
        'Red and White' => ['Red', 'White'],
        'Blue and White' => ['Blue', 'White'],
        'White and Gray' => ['White', 'Gray'],
    ];
    $colorSets = [];
    foreach ($pairs as $name => $members) {
        $colorSets[] = makeColorSet($name, array_map(fn ($c) => $colors[$c], $members), [$collection['id']]);
    }

    $product = makeProduct('Caixa Redonda');
    foreach ($colorSets as $set) {
        makeVariant($product, $set);
    }

    return ['product' => $product, 'collection' => $collection, 'color_sets' => $colorSets, 'colors' => $colors];
}

/** The Pequeno / Médio / Grande rows the schema seeds, keyed by name. */
function sizes(): array
{
    return collect(test()->getJson('/api/sizes/')->json('sizes'))->keyBy('name')->all();
}

/** A real, decodable image of the given format, as an uploadable file. */
function photo(string $name = 'caixa.jpg', string $format = 'jpeg', int $width = 8, int $height = 8): UploadedFile
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, imagecolorallocate($image, 200, 120, 40));
    ob_start();
    match ($format) {
        'png' => imagepng($image),
        'webp' => imagewebp($image),
        default => imagejpeg($image),
    };

    return UploadedFile::fake()->createWithContent($name, ob_get_clean());
}
