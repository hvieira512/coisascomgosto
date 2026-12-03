<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * When app:sweep first found each upload with no row pointing at it. A cascade
 * removes photograph rows without a trace, and the file's own mtime is its
 * upload date, so this is the only record of when a file stopped being used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unreferenced_files', function (Blueprint $table) {
            $table->string('url')->primary();
            $table->dateTime('since');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unreferenced_files');
    }
};
