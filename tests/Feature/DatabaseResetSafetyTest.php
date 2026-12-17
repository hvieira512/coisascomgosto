<?php

use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/*
 * Rebuilding the Flask schema once emptied the users table on a real database
 * and left the owners locked out of their own dashboard. Here that is two
 * guarantees: the commands that drop every table refuse to run outside the test
 * suite, and reseeding the catalogue leaves the accounts alone.
 */

function seedCatalogue(): void
{
    test()->artisan('db:seed', ['--force' => true])->assertSuccessful();
}

describe('the destructive commands', function () {
    it('refuse to run outside the test suite, and the accounts survive', function (string $command) {
        makeUser('hugo');

        $result = Process::path(base_path())
            ->env(['APP_ENV' => 'local', 'MYSQL_DATABASE' => config('database.connections.mysql.database')])
            ->run([PHP_BINARY, 'artisan', $command, '--force', '--no-interaction']);

        expect($result->failed())->toBeTrue($result->output())
            ->and($result->output())->toContain('prohibited')
            ->and(User::pluck('username')->all())->toBe(['hugo']);
    })->with(['migrate:fresh', 'migrate:reset', 'migrate:refresh', 'db:wipe']);
});

describe('db:seed', function () {
    it('refuses to run in production, and the catalogue survives', function () {
        ProductType::create(['name' => 'Tipo de teste']);

        $result = Process::path(base_path())
            ->env(['APP_ENV' => 'production', 'MYSQL_DATABASE' => config('database.connections.mysql.database')])
            ->run([PHP_BINARY, 'artisan', 'db:seed', '--force', '--no-interaction']);

        expect($result->failed())->toBeTrue($result->output())
            ->and($result->output())->toContain('prohibited')
            ->and(ProductType::where('name', 'Tipo de teste')->exists())->toBeTrue();
    });
});

describe('reseeding the catalogue', function () {
    it('keeps the accounts', function () {
        makeUser('hugo');

        seedCatalogue();

        expect(User::pluck('username')->all())->toBe(['hugo']);
    });

    // A preserved row that cannot be logged into is no better than none.
    it('keeps the password hash and the email', function () {
        $hugo = makeUser('hugo');

        seedCatalogue();

        expect(DB::table('users')->where('username', 'hugo')->first())
            ->password->toBe($hugo->password)
            ->email->toBe('hugo@example.com');
    });

    it('keeps the ids, so references still point at the same person', function () {
        $first = makeUser('hugo');
        $second = makeUser('maria');

        seedCatalogue();

        expect(User::orderBy('id')->pluck('username', 'id')->all())->toBe([$first->id => 'hugo', $second->id => 'maria']);
    });

    // Preserving accounts must not turn the reseed into a no-op.
    it('still replaces the catalogue', function () {
        ProductType::create(['name' => 'Tipo de teste']);
        makeUser('hugo');

        seedCatalogue();

        expect(ProductType::where('name', 'Tipo de teste')->exists())->toBeFalse()
            ->and(ProductType::where('name', 'Caixa')->exists())->toBeTrue();
    });

    it('points every photograph at a file in the repository', function () {
        seedCatalogue();

        $missing = ProductImage::pluck('url')->reject(fn ($url) => is_file(public_path($url)));

        expect(ProductImage::count())->toBeGreaterThan(0)
            ->and($missing->all())->toBe([]);
    });

    // Newest first is the shop's order, so pieces seeded a second apart would
    // swap places between runs and the appearance baselines with them.
    it('gives every piece the same age', function () {
        seedCatalogue();

        expect(DB::table('products')->distinct()->count('created_at'))->toBe(1);
    });

    it('does not mind an empty users table', function () {
        seedCatalogue();

        expect(User::count())->toBe(0);
    });
});

// A table the seeder does not know about would keep its rows across a reseed,
// pointing at ids that now mean something else.
it('decides, for every table in the schema, whether reseeding empties it', function () {
    $tables = collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0])->sort()->values()->all();
    $known = collect([...DatabaseSeeder::CATALOGUE_TABLES, ...DatabaseSeeder::KEPT_TABLES])->sort()->values()->all();

    expect($known)->toBe($tables);
});
