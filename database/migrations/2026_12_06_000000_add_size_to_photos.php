<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The viewer needs each photograph's size before it can lay one out, and
 * without it had to download the whole set to measure it. Null until the file
 * is measured: rows from before this are filled by `php artisan app:measure-photos`.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['product_images', 'event_photos'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedSmallInteger('width')->nullable()->after('url');
                $table->unsignedSmallInteger('height')->nullable()->after('width');
            });
        }
    }

    public function down(): void
    {
        foreach (['product_images', 'event_photos'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['width', 'height']);
            });
        }
    }
};
