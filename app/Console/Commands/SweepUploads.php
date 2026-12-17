<?php

namespace App\Console\Commands;

use App\Support\Uploads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * The only thing in the project that deletes a photograph. Removing one in the
 * dashboard marks its row, which `model:prune` drops 30 days later; deleting a
 * piece or a colour removes rows and leaves the files, because the owners' only
 * copy of a photograph may be the one they uploaded. A file goes once it has
 * been unused for --days.
 *
 * The application schedules nothing: in production the deploy user's crontab
 * runs this weekly, after the nightly `model:prune` (deploy/setup-server.sh).
 */
class SweepUploads extends Command
{
    protected $signature = 'app:sweep {--days=30 : How long a file must have been unreferenced} {--dry-run : List what would go, delete nothing}';

    protected $description = 'Delete uploaded files no row has pointed at for --days';

    public function handle(): void
    {
        $days = (int) $this->option('days');
        $dryRun = (bool) $this->option('dry-run');

        $referenced = Uploads::referenced();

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
    }
}
