<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Moves website content uploads (news images, notices, events, tenders,
 * downloads and media gallery files) from the private disk to the public disk.
 *
 * A previous change made every upload use the private disk. Applicant documents
 * must stay private, but public website content has to be web-served, otherwise
 * article banners and inline images stop loading on the public site.
 */
class PublishContentStorage extends Command
{
    protected $signature = 'content:publish-storage {--dry-run : List the files that would be moved without moving them}';

    protected $description = 'Move public website content uploads from the private disk to the public disk';

    /** Top-level folders that hold public website content. */
    private const DIRECTORIES = ['content', 'website-media'];

    public function handle(): int
    {
        $local = Storage::disk('local');
        $public = Storage::disk('public');
        $dryRun = (bool) $this->option('dry-run');
        $moved = 0;
        $skipped = 0;

        foreach (self::DIRECTORIES as $directory) {
            foreach ($local->allFiles($directory) as $path) {
                if ($public->exists($path)) {
                    $this->line("skip (already public): {$path}");
                    $skipped++;
                    continue;
                }

                if ($dryRun) {
                    $this->line("would move: {$path}");
                    $moved++;
                    continue;
                }

                $stream = $local->readStream($path);
                if (!is_resource($stream)) {
                    $this->warn("skip (unreadable): {$path}");
                    $skipped++;
                    continue;
                }

                $written = $public->writeStream($path, $stream);
                fclose($stream);

                if (!$written || !$public->exists($path)) {
                    $this->warn("skip (write failed): {$path}");
                    $skipped++;
                    continue;
                }

                $local->delete($path);
                $this->line("moved: {$path}");
                $moved++;
            }
        }

        $this->info(($dryRun ? 'Would move ' : 'Moved ') . $moved . " file(s), skipped {$skipped}.");

        return self::SUCCESS;
    }
}
