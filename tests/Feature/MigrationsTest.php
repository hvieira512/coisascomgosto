<?php

use Illuminate\Support\Facades\DB;

/*
 * The migrations build the whole schema on an empty database: a scratch one,
 * created and dropped as root.
 */

const MIGRATIONS_SCRATCH = 'ccg_c_migrations_test';

/** Every migration in the repository, in the order Laravel runs them. */
function migrationsAll(): array
{
    return collect(glob(database_path('migrations/*.php')))->map(fn ($f) => basename($f, '.php'))->sort()->values()->all();
}

const MIGRATIONS_TABLES = [
    'collection_color_sets', 'collections', 'color_set_colors', 'color_sets', 'colors', 'contacts', 'event_photos', 'events',
    'materials', 'migrations', 'product_images', 'product_materials', 'product_sizes', 'product_types',
    'product_variants', 'products', 'sizes', 'storefront_events', 'unreferenced_files', 'users',
];

function migrationsScratch()
{
    return DB::connection('scratch');
}

function migrationsRun(): void
{
    test()->artisan('migrate', ['--database' => 'scratch', '--force' => true])->assertSuccessful();
}

function migrationsTables(): array
{
    return collect(migrationsScratch()->select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0])->sort()->values()->all();
}

beforeEach(function () {
    $mysql = config('database.connections.mysql');
    $root = ['username' => 'root', 'password' => env('MYSQL_ROOT_PASSWORD', 'root')];
    config([
        'database.connections.scratch_root' => [...$mysql, ...$root, 'database' => ''],
        'database.connections.scratch' => [...$mysql, ...$root, 'database' => MIGRATIONS_SCRATCH],
    ]);
    DB::connection('scratch_root')->statement('DROP DATABASE IF EXISTS '.MIGRATIONS_SCRATCH);
    DB::connection('scratch_root')->statement('CREATE DATABASE '.MIGRATIONS_SCRATCH.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
});

afterEach(function () {
    DB::purge('scratch');
    DB::connection('scratch_root')->statement('DROP DATABASE IF EXISTS '.MIGRATIONS_SCRATCH);
});

describe('on an empty database', function () {
    it('builds the whole schema and records it', function () {
        migrationsRun();

        expect(migrationsTables())->toBe(MIGRATIONS_TABLES)
            ->and(migrationsScratch()->table('migrations')->pluck('migration')->all())->toBe(migrationsAll());
    });

    it('seeds the sizes, accents intact', function () {
        migrationsRun();

        expect(migrationsScratch()->table('sizes')->orderBy('position')->pluck('name')->all())->toBe(['Pequeno', 'Médio', 'Grande']);
    });

    it('writes the cascades into the foreign keys', function () {
        migrationsRun();

        $rules = collect(migrationsScratch()->select(
            'SELECT constraint_name AS name, delete_rule AS rule FROM information_schema.referential_constraints WHERE constraint_schema = ?',
            [MIGRATIONS_SCRATCH],
        ))->pluck('rule', 'name');

        expect($rules)->toHaveCount(18)
            ->and($rules['fk_products_type'])->toBe('RESTRICT')
            ->and($rules['fk_products_default_size'])->toBe('SET NULL')
            ->and($rules['fk_product_images_variant'])->toBe('CASCADE')
            ->and($rules['fk_product_variants_color_set'])->toBe('RESTRICT');
    });

    it('does not apply twice', function () {
        migrationsRun();

        $this->artisan('migrate', ['--database' => 'scratch', '--force' => true])
            ->expectsOutputToContain('Nothing to migrate')
            ->assertSuccessful();
    });
});

// A database from before the visitors' words stopped being kept.
it('forgets the search words, result counts and sizes already recorded', function () {
    $last = 'database/migrations/2026_12_17_000000_forget_what_visitors_searched_for.php';
    $earlier = array_values(array_filter(glob(database_path('migrations/*.php')), fn ($f) => ! str_ends_with($f, basename($last))));
    foreach ($earlier as $file) {
        test()->artisan('migrate', ['--database' => 'scratch', '--force' => true, '--path' => $file, '--realpath' => true])->assertSuccessful();
    }
    $size = migrationsScratch()->table('sizes')->value('id');
    migrationsScratch()->table('storefront_events')->insert([
        ['kind' => 'search', 'term' => 'maria 912345678', 'results' => 0, 'size_id' => null],
        ['kind' => 'enquiry', 'term' => null, 'results' => null, 'size_id' => $size],
    ]);

    migrationsRun();

    expect(migrationsScratch()->table('storefront_events')->get(['kind', 'term', 'results', 'size_id'])->map(fn ($row) => (array) $row)->all())->toBe([
        ['kind' => 'search', 'term' => null, 'results' => null, 'size_id' => null],
        ['kind' => 'enquiry', 'term' => null, 'results' => null, 'size_id' => null],
    ]);
});

it('leaves nothing pending on the test database', function () {
    $this->artisan('migrate:status')->doesntExpectOutputToContain('Pending')->assertSuccessful();
});
