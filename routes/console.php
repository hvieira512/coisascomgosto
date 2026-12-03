<?php

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/*
 * The only thing in the project that deletes a photograph. Removing one in the
 * dashboard marks its row, which `model:prune` drops 30 days later; deleting a
 * piece or a colour removes rows and leaves the files, because the owners' only
 * copy of a photograph may be the one they uploaded. A file goes once it has
 * been unused for --days. Run it by hand, or from cron; nothing calls it
 * automatically.
 */
Artisan::command('app:sweep {--days=30 : How long a file must have been unreferenced} {--dry-run : List what would go, delete nothing}', function () {
    $days = (int) $this->option('days');
    $dryRun = (bool) $this->option('dry-run');

    // Removed photographs included: they are restorable, so still in use.
    $referenced = DB::table('product_images')->pluck('url')
        ->merge(DB::table('event_photos')->pluck('url'))
        ->merge(DB::table('collections')->whereNotNull('image_url')->pluck('image_url'))
        ->all();

    // A cascade drops photograph rows without marking them, and a file's mtime
    // is its upload date, so the grace counts from the first sweep that finds a
    // file unused. A file used again loses its mark.
    $unused = Uploads::sweep($referenced, 0, dryRun: true);
    if (! $dryRun) {
        DB::table('unreferenced_files')->whereNotIn('url', $unused)->delete();
        DB::table('unreferenced_files')->insertOrIgnore(array_map(fn ($url) => ['url' => $url, 'since' => now()], $unused));
    }
    $expired = DB::table('unreferenced_files')->where('since', '<=', now()->subDays($days))->pluck('url')->all();

    $removed = Uploads::sweep([...$referenced, ...array_diff($unused, $expired)], $days, $dryRun);
    if (! $dryRun) {
        DB::table('unreferenced_files')->whereIn('url', $removed)->delete();
    }

    foreach ($removed as $url) {
        $this->line(($dryRun ? 'would remove ' : 'removed ').$url);
    }
    $this->info($dryRun
        ? count($removed).' file(s) would go; nothing was changed.'
        : 'Files removed: '.count($removed).'.');
})->purpose('Delete uploaded files no row has pointed at for --days');

/*
 * Photographs saved since the sizes were stored measure themselves; this fills
 * in the ones from before. Safe to run again: it only reads rows still without
 * a size, and leaves a row whose file is missing as it is.
 */
Artisan::command('app:measure-photos', function () {
    $measured = 0;
    $missing = 0;
    foreach (['product_images', 'event_photos'] as $table) {
        foreach (DB::table($table)->whereNull('width')->get(['id', 'url']) as $row) {
            [$width, $height] = Uploads::size($row->url);
            if ($width === null) {
                $this->warn("missing {$row->url}");
                $missing++;

                continue;
            }
            DB::table($table)->where('id', $row->id)->update(['width' => $width, 'height' => $height]);
            $measured++;
        }
    }

    $this->info("Measured: {$measured}. Missing files: {$missing}.");
})->purpose('Store the size of photographs saved before sizes were');

/*
 * The only way an account is made: every account can rewrite the whole
 * catalogue, so none comes from the open web. The password is prompted for, so
 * it stays out of the shell history.
 */
Artisan::command('app:create-user {username}', function (string $username) {
    $email = (string) $this->ask('E-mail (used for the account only; nothing is sent)');
    $password = (string) $this->secret('Password');
    $repeat = (string) $this->secret('Repeat the password');

    // The password is long because the account can rewrite the whole
    // catalogue, and the login lockout is the only other thing standing
    // between it and a guess.
    $validator = Validator::make(
        ['username' => $username, 'email' => $email, 'password' => $password, 'password_confirmation' => $repeat],
        [
            'username' => ['required', 'max:80', 'unique:users'],
            'email' => ['required', 'email:filter', 'max:190', 'unique:users'],
            'password' => ['required', 'min:12', 'confirmed'],
        ],
    );
    if ($validator->fails()) {
        $this->fail($validator->errors()->first());
    }

    User::create(['username' => $username, 'email' => $email, 'password' => $password]);
    $this->info("Account created: {$username}");
})->purpose('Create an account for the dashboard');
