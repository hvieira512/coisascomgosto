<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Color;
use App\Models\ColorSet;
use App\Models\Contact;
use App\Models\Event;
use App\Models\EventPhoto;
use App\Models\Material;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Development data, built from the workshop's own Instagram and Facebook posts.
 * The catalogue itself is plain data in catalogue.php next to this file.
 *
 * Re-runnable: it empties the catalogue first. Accounts are left alone.
 *
 *     php artisan db:seed
 */
class DatabaseSeeder extends Seeder
{
    // Emptied and refilled. A new table goes here or in KEPT_TABLES; a test
    // fails until it is in one of them.
    public const CATALOGUE_TABLES = [
        'product_images', 'product_sizes', 'product_materials', 'product_variants', 'products',
        'collection_color_sets', 'color_set_colors', 'color_sets', 'colors',
        'product_types', 'collections', 'materials', 'event_photos', 'events',
    ];

    // Not truncated: the accounts, the rows the schema ships (the contact row is
    // updated in place below), the visitors' history and the sweep's marks.
    public const KEPT_TABLES = ['users', 'sizes', 'contacts', 'storefront_events', 'unreferenced_files', 'migrations'];

    private const CONTACT = [
        'address' => 'Rua de Cardielos, n. 222, Viana do Castelo',
        'email' => 'coisascomgosto@hotmail.com',
        'whatsapp' => '939320334',
        'maps_url' => 'https://maps.app.goo.gl/bAYkhcE3gvaKDw5W9',
        'facebook_url' => 'https://www.facebook.com/coisascomgosto.vianadocastelo/',
        'instagram_url' => 'https://www.instagram.com/coisascomgosto.vianadocastelo/',
    ];

    public function run(): void
    {
        $catalogue = require __DIR__.'/catalogue.php';

        // TRUNCATE rather than DELETE, so the catalogue gets the same ids every
        // time; MySQL refuses it on a table a foreign key points at unless the
        // checks are off. `users` is not on the list.
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach (self::CATALOGUE_TABLES as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }

        $materials = collect($catalogue['materials'])->mapWithKeys(fn ($name) => [$name => Material::create(['name' => $name])->id]);
        $colors = collect($catalogue['colors'])->map(fn ($hex, $name) => Color::create(['name' => $name, 'hex' => $hex])->id);
        $collections = collect($catalogue['collections'])->map(fn ($description, $name) => Collection::create(['name' => $name, 'description' => $description])->id);

        $sets = collect($catalogue['color_sets'])->map(function ($spec, $name) use ($colors, $collections) {
            [$colorNames, $collectionNames] = $spec;
            $set = ColorSet::create(['name' => $name]);
            $set->setColors(array_map(fn ($c) => $colors[$c], $colorNames));
            $set->collections()->sync(array_map(fn ($c) => $collections[$c], $collectionNames));

            return $set->id;
        });

        $types = collect($catalogue['types'])->map(fn ($spec, $name) => ProductType::create(['name' => $name, 'icon' => $spec[0], 'description' => $spec[1]])->id);

        $images = 0;
        foreach ($catalogue['products'] as $name => [$type, $description, $materialNames, $variants]) {
            $product = Product::create(['name' => $name, 'type_id' => $types[$type], 'description' => $description]);
            $product->materials()->sync(array_map(fn ($m) => $materials[$m], $materialNames));
            $position = 0;
            foreach ($variants as $setName => $photos) {
                $variant = ProductVariant::create(['product_id' => $product->id, 'color_set_id' => $sets[$setName]]);
                foreach ($photos as [$file, $alt]) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'url' => "/static/img/products/{$file}",
                        'alt' => $alt,
                        'position' => ++$position,
                    ]);
                    $images++;
                }
            }
        }

        // The shop lists the newest pieces first. Seeding takes long enough to
        // cross a second, which would reorder them from one run to the next.
        DB::table('products')->update(['created_at' => now()]);

        // [year, name, what its photos' alt text calls it, first day, last day, place, photographs]
        $editions = [];
        foreach ($catalogue['romaria'] as $year => [$from, $to, $photos]) {
            $editions[] = [$year, "Exposição/Feira de Artesanato da Romaria d'Agonia", "Romaria d'Agonia", $from, $to, 'Jardim Público, Viana do Castelo', $photos];
        }
        foreach ($catalogue['natal'] as $year => [$from, $to, $place, $photos]) {
            $editions[] = [$year, 'Mercado de Natal', 'Mercado de Natal', $from, $to, $place, $photos];
        }

        foreach ($editions as [$year, $name, $short, $from, $to, $place, $photos]) {
            $event = Event::create(['name' => $name, 'location' => $place, 'starts_on' => $from, 'ends_on' => $to]);
            foreach ($photos as $index => $id) {
                $credit = $catalogue['credits'][$id] ?? null;
                EventPhoto::create([
                    'event_id' => $event->id,
                    'url' => "/static/img/events/seed/{$id}.jpg",
                    'alt' => "{$short} {$year}".($credit ? ", {$credit}" : ''),
                    'position' => $index + 1,
                ]);
            }
        }

        Contact::updateOrCreate(['id' => 1], self::CONTACT);

        $this->command?->info(sprintf('Seeded %d products, %d product types, %d colour sets, %d images, %d events.',
            count($catalogue['products']), count($catalogue['types']), count($catalogue['color_sets']), $images, count($editions)));
    }
}
