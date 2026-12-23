<?php

namespace App\Console\Commands;

use App\Imports\Wordpress\LiveSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/** Bring new (and optionally edited) properties from the old WordPress site, with photos. */
class SyncWordpress extends Command
{
    protected $signature = 'wordpress:sync
        {--dry-run : Only show what would change}
        {--update : Also refresh properties edited in WordPress (fields only, not photos)}
        {--unpublish : Unpublish properties no longer published in WordPress}
        {--no-images : Skip copying photos}
        {--limit=0 : Import at most this many new properties}
        {--root= : WordPress folder (default: config services.wordpress.root)}';

    protected $description = 'Import properties added to the old WordPress site since the first import, with their photos.';

    public function handle(): int
    {
        $sync = new LiveSync($this->option('root') ?: null);
        $s = $sync->summary();
        $this->info("WordPress published: {$s['wp_published']} | new: {$s['missing']} | edited: {$s['changed']} | no longer published: {$s['gone']}");
        if ($this->option('dry-run')) {
            return self::SUCCESS;
        }

        $ids = $sync->missingIds();
        if ($limit = (int) $this->option('limit')) {
            $ids = array_slice($ids, 0, $limit);
        }
        $r = $sync->import($ids, !$this->option('no-images'));
        $this->info("Created {$r['created']} properties with {$r['images']} photos.");

        if ($this->option('update')) {
            $u = $sync->import($sync->changedIds(), false);
            $this->info("Updated {$u['updated']} properties.");
            $r['failed'] += $u['failed'];
        }
        if ($this->option('unpublish')) {
            $this->info('Unpublished ' . $sync->unpublishGone() . ' properties.');
        }
        foreach ($r['failed'] as $id => $msg) {
            $this->warn("WordPress #{$id}: {$msg}");
        }
        Artisan::call('cache:clear');

        return self::SUCCESS;
    }
}
