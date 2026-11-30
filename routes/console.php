<?php

use App\Models\User;
use App\Support\Uploads;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/*
 * The only thing in the project that deletes a photograph. Removing one in the
 * dashboard marks its row; deleting a piece or a colour removes rows and leaves
 * the files, because the owners' only copy of a photograph may be the one they
 * uploaded. It also prunes the event log, which otherwise grows forever. Run it
 * by hand, or from cron; nothing calls it automatically.
 */
Artisan::command('app:sweep {--days=30 : How long a file must have been unreferenced} {--dry-run : List what would go, delete nothing}', function () {
    $days = (int) $this->option('days');
    $dryRun = (bool) $this->option('dry-run');

    // On PHP's clock, which is the one that marked the row; MySQL's can run
    // seconds apart. Inclusive: DATETIME keeps whole seconds, so --days=0 must
    // still reach a row marked in the current second.
    $purged = $dryRun ? 0 : DB::table('product_images')
        ->whereNotNull('deleted_at')
        ->where('deleted_at', '<=', now()->subDays($days))
        ->delete();

    // A year of events plus the window before it, which the dashboard compares against.
    $pruned = $dryRun ? 0 : DB::table('storefront_events')->whereRaw('created_at < NOW() - INTERVAL 400 DAY')->delete();

    // Removed photographs included: they are restorable, so still in use.
    $referenced = DB::table('product_images')->pluck('url')
        ->merge(DB::table('collections')->whereNotNull('image_url')->pluck('image_url'))
        ->all();

    $removed = Uploads::sweep($referenced, $days, $dryRun);

    foreach ($removed as $url) {
        $this->line(($dryRun ? 'would remove ' : 'removed ').$url);
    }
    $this->info($dryRun
        ? count($removed).' file(s) would go; nothing was changed.'
        : "Rows purged: {$purged}. Events pruned: {$pruned}. Files removed: ".count($removed).'.');
})->purpose('Delete uploaded files no row points at any more, and storefront events older than 400 days');

/*
 * The only way an account is made: every account can rewrite the whole
 * catalogue, so none comes from the open web. The password is prompted for, so
 * it stays out of the shell history.
 */
Artisan::command('app:create-user {username}', function (string $username) {
    $email = (string) $this->ask('E-mail (used for the account only; nothing is sent)');
    $password = (string) $this->secret('Password');
    $repeat = (string) $this->secret('Repeat the password');

    // The account can rewrite the whole catalogue, and the login lockout is
    // the only other thing standing between it and a guess.
    if (mb_strlen($password) < 12) {
        $this->fail('The password is shorter than 12 characters.');
    }
    if ($password !== $repeat) {
        $this->fail('The passwords do not match.');
    }
    if (mb_strlen($username) > 80) {
        $this->fail('The username is longer than 80 characters.');
    }
    // Deliberately loose: it rejects typos, not exotic-but-valid addresses.
    if (mb_strlen($email) > 190 || ! preg_match('/^([A-Za-z0-9]+[._-])*[A-Za-z0-9]+@[A-Za-z0-9-]+(\.[A-Za-z]{2,})+$/', $email)) {
        $this->fail("The e-mail {$email} is not valid.");
    }
    if (User::where('username', $username)->exists()) {
        $this->fail("The username {$username} is already taken.");
    }
    if (User::where('email', $email)->exists()) {
        $this->fail("The e-mail {$email} is already taken.");
    }

    User::create(['username' => $username, 'email' => $email, 'password' => Hash::make($password)]);
    $this->info("Account created: {$username}");
})->purpose('Create an account for the dashboard');
