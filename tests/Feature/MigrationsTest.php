<?php

use Illuminate\Support\Facades\DB;

// The sizes are seeded by a migration, so a wrong connection charset would
// mangle them on every fresh install.
it('seeds the sizes, accents intact', function () {
    expect(DB::table('sizes')->orderBy('position')->pluck('name')->all())->toBe(['Pequeno', 'Médio', 'Grande']);
});
