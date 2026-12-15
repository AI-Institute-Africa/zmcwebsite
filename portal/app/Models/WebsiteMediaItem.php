<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteMediaItem extends Model
{
    protected $fillable = [
        'type', 'title', 'description', 'caption', 'category', 'location', 'event_date', 'file_path', 'thumbnail_path', 'external_url',
        'is_published', 'is_cover', 'published_at', 'display_order', 'created_by',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_cover' => 'boolean',
        'event_date' => 'date:Y-m-d',
        'published_at' => 'datetime',
        'display_order' => 'integer',
    ];

    /** The name the website groups pictures under: the Album name, or the Title when none was typed. */
    public function albumKey(): string
    {
        $album = trim((string) $this->category);
        $key = $album !== '' ? $album : trim((string) $this->title);
        return $key !== '' ? $key : 'General';
    }

    /** Pictures that belong to the same album as the given one (the same rule the website uses to group them). */
    public function scopeInAlbumOf($query, self $item)
    {
        return $this->scopeInAlbum($query, $item->albumKey());
    }

    public function scopeInAlbum($query, string $key)
    {
        return $query->where('type', 'image')
            ->whereRaw("COALESCE(NULLIF(TRIM(category), ''), NULLIF(TRIM(title), ''), 'General') = ?", [$key]);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
