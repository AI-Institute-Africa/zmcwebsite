<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** One edition of the ZMC Magazine shown on the public website's Magazine page. */
class WebsiteMagazineIssue extends Model
{
    protected $fillable = [
        'title',
        'issue_label',
        'description',
        'cover_path',
        'file_path',
        'file_original_name',
        'file_size_bytes',
        'external_url',
        'display_order',
        'is_published',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
        'display_order' => 'integer',
        'file_size_bytes' => 'integer',
    ];

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function fileUrl(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    public function fileSizeLabel(): ?string
    {
        $bytes = (int) $this->file_size_bytes;
        if ($bytes <= 0) {
            return null;
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1) . ' MB';
        }

        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
