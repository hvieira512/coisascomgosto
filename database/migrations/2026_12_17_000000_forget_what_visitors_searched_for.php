<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * The words a visitor typed into the search, how many pieces they found, and
 * the size of an enquiry: written, never read, and the words could hold a name
 * or a phone number. Nothing records them any more; this forgets what was
 * kept. The columns go in a later release, so the one before this can still
 * write to them while a deploy swaps containers.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('storefront_events')
            ->where(fn ($q) => $q->whereNotNull('term')->orWhereNotNull('results')->orWhereNotNull('size_id'))
            ->update(['term' => null, 'results' => null, 'size_id' => null]);
    }
};
