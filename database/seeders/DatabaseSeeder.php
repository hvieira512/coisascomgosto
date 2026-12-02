<?php

namespace Database\Seeders;

use App\Models\Collection;
use App\Models\Color;
use App\Models\ColorSet;
use App\Models\Contact;
use App\Models\Event;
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
    private const CATALOGUE_TABLES = [
        'product_images', 'product_sizes', 'product_materials', 'product_variants', 'products',
        'collection_color_sets', 'color_set_colors', 'color_sets', 'colors',
        'product_types', 'collections', 'materials', 'event_photos', 'events',
    ];

    private const CONTACT = [
        'address' => 'Rua de Cardielos, n. 222, Viana do Castelo',
        'email' => 'geral@coisascomgosto.pt',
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

        Event::create([
            'name' => "XXIV Exposição/Feira de Artesanato da Romaria d'Agonia",
            'location' => 'Jardim Público, Viana do Castelo',
            'description' => 'Cerca de 50 expositores, dezassete dias de feira no jardim.',
            'starts_on' => '2026-08-07',
            'ends_on' => '2026-08-23',
            'url' => 'https://www.facebook.com/coisascomgosto.vianadocastelo/',
        ]);

        Contact::updateOrCreate(['id' => 1], self::CONTACT);

        $this->command?->info(sprintf('Seeded %d products, %d product types, %d colour sets, %d images, 1 event.',
            count($catalogue['products']), count($catalogue['types']), count($catalogue['color_sets']), $images));
    }
}
