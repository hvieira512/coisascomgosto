<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Bearer tokens carry the version current when they were issued; signing out
 * bumps it, and a token with an older one is refused. Tokens from before this
 * column carry none and count as 0, so nobody is signed out by the deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('token_version')->default(0)->after('password');
        });
    }
};
