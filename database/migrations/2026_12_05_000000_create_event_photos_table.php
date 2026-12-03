<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Photographs of a fair, in the order the owners give them. The alt text is
 * the event's own name and year, so there is no column for it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_photos', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('event_id');
            $table->string('url', 500);
            $table->integer('position')->default(0);
            $table->dateTime('deleted_at')->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->index('event_id', 'idx_event_photos_event');
            $table->index('deleted_at', 'idx_event_photos_deleted');
            $table->foreign('event_id', 'fk_event_photos_event')
                ->references('id')->on('events')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_photos');
    }
};
