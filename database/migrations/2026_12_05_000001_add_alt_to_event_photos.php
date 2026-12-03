<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Some fair photographs are other people's and must credit them, so a photo may
 * carry its own alt text; without one it still reads as the event and year.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_photos', function (Blueprint $table) {
            $table->string('alt', 255)->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('event_photos', function (Blueprint $table) {
            $table->dropColumn('alt');
        });
    }
};
