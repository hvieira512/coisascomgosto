<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/*
 * The Flask app recorded its migrations in schema_migrations. Kept because it
 * has run everywhere; the `migrations` table is the only record now.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('schema_migrations');
    }
};
