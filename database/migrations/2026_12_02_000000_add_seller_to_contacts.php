<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The seller is a sole trader, so the law (DL 7/2004, art. 10) wants their
 * name and NIF on the site beside the shop's address.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->string('seller_name', 120)->nullable()->after('id');
            $table->char('seller_nif', 9)->nullable()->after('seller_name');
        });
    }
};
