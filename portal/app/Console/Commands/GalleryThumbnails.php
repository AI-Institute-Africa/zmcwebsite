<?php

namespace App\Console\Commands;

use App\Models\WebsiteMediaItem;
use App\Support\GalleryThumbnail;
use Illuminate\Console\Command;

class GalleryThumbnails extends Command
{
    protected $signature = 'gallery:thumbnails {--dry-run : Only count the pictures that need a thumbnail}';
    protected $description = 'Make small thumbnails for gallery pictures that do not have one yet (the website uses them on album cards and grids)';

    public function handle(): int
    {
        $query = WebsiteMediaItem::query()->where('type', 'image')->whereNotNull('file_path')->whereNull('thumbnail_path');
        $total = (clone $query)->count();
        $this->info("Pictures without a thumbnail: {$total}");
        if ($this->option('dry-run') || $total === 0) {
            return self::SUCCESS;
        }

        $made = 0;
        $skipped = 0;
        $query->orderBy('id')->each(function (WebsiteMediaItem $item) use (&$made, &$skipped) {
            $thumb = GalleryThumbnail::make($item->file_path);
            if ($thumb) {
                $item->forceFill(['thumbnail_path' => $thumb])->save();
                $made++;
            } else {
                $skipped++;
            }
        });

        $this->info("Thumbnails made: {$made}. Skipped (unreadable or too large): {$skipped}.");
        return self::SUCCESS;
    }
}
