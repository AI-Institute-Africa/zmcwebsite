<?php

namespace App\Support;

use App\Models\WebsiteMediaItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Album-level and bulk operations for the website Gallery. An album is the set of pictures that
 * the website groups together: the Album name, or the upload Title when no Album name was typed.
 */
class GalleryAlbums
{
    /** One row per album for the PR screen: name, counts, cover picture and the shared details. */
    public static function summaries(?Collection $images = null): Collection
    {
        $images ??= WebsiteMediaItem::query()->where('type', 'image')->orderBy('id')->get();

        return $images->groupBy(fn (WebsiteMediaItem $item) => $item->albumKey())->map(function (Collection $items, string $key) {
            $cover = $items->firstWhere('is_cover', true) ?? $items->first();
            $first = fn (string $field) => $items->first(fn ($item) => filled($item->{$field}))?->{$field};

            return (object) [
                'key' => $key,
                'count' => $items->count(),
                'published' => $items->where('is_published', true)->count(),
                'cover_path' => $cover?->thumbnail_path ?: $cover?->file_path,
                'description' => $first('description'),
                'location' => $first('location'),
                'event_date' => $first('event_date'),
                'has_album_name' => $items->contains(fn ($item) => filled(trim((string) $item->category))),
            ];
        })->values();
    }

    /** Rename an album and/or set its shared details on every picture in it. Returns how many pictures changed. */
    public static function updateAlbum(string $key, string $newName, ?string $description, ?string $location, $eventDate): int
    {
        $newName = trim($newName);
        $changes = [
            'description' => filled($description) ? trim($description) : null,
            'location' => filled($location) ? trim($location) : null,
            'event_date' => filled($eventDate) ? $eventDate : null,
        ];
        // Only touch the album name when it really changed (a Title-only album keeps using its Title).
        if ($newName !== '' && $newName !== $key) {
            $changes['category'] = $newName;
        }

        return WebsiteMediaItem::inAlbum($key)->update($changes);
    }

    /** Delete every picture of an album, with its files. */
    public static function deleteAlbum(string $key): int
    {
        return self::deleteItems(WebsiteMediaItem::inAlbum($key)->get());
    }

    /**
     * Apply one action to several items: delete, publish, unpublish, or move to an album.
     * Returns how many items were changed.
     */
    public static function bulk(array $ids, string $action, ?string $album = null): int
    {
        $items = WebsiteMediaItem::query()->whereIn('id', array_map('intval', $ids))->get();
        if ($items->isEmpty()) {
            return 0;
        }

        switch ($action) {
            case 'delete':
                return self::deleteItems($items);
            case 'publish':
                return WebsiteMediaItem::whereIn('id', $items->pluck('id'))->update(['is_published' => true, 'published_at' => now()]);
            case 'unpublish':
                return WebsiteMediaItem::whereIn('id', $items->pluck('id'))->update(['is_published' => false]);
            case 'move':
                $album = trim((string) $album);
                if ($album === '') {
                    return 0;
                }
                // A moved picture joins the target album as an ordinary picture (it does not take over that album's cover).
                return WebsiteMediaItem::whereIn('id', $items->where('type', 'image')->pluck('id'))->update(['category' => $album, 'is_cover' => false]);
        }

        return 0;
    }

    public static function deleteItems(Collection $items): int
    {
        foreach ($items as $item) {
            foreach ([$item->file_path, $item->thumbnail_path] as $path) {
                if ($path) {
                    Storage::disk('public')->delete($path);
                    Storage::disk('local')->delete($path);
                }
            }
            $item->delete();
        }

        return $items->count();
    }
}
