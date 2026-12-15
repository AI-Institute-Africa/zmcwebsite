<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteDownload extends Model
{
    protected $fillable = [
        'title',
        'description',
        'category',
        'subcategory',
        'version',
        'language',
        'effective_date',
        'display_order',
        'featured',
        'file_path',
        'static_path',
        'file_original_name',
        'file_mime',
        'file_size_bytes',
        'is_published',
        'published_at',
        'created_by',
    ];

    protected $casts = [
        'is_published'  => 'boolean',
        'published_at'  => 'datetime',
        'effective_date' => 'date',
        'file_size_bytes' => 'integer',
        'display_order' => 'integer',
        'featured' => 'boolean',
    ];

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'registration_accreditation_forms' => 'Registration & Accreditation Forms',
            'accreditation_forms'   => 'Accreditation Forms',
            'registration_forms'    => 'Registration Forms',
            'foia_forms'            => 'FOIA Forms',
            'annual_reports'        => 'Annual Reports',
            'organizational_documents' => 'Organizational Documents',
            'policies_guidelines'   => 'Policies & Guidelines',
            'legislation'           => 'Legislation',
            'statutory_instruments' => 'Statutory Instruments',
            default                 => ucwords(str_replace('_', ' ', $this->category ?? 'other')),
        };
    }

    /**
     * Where the public website sends the visitor: an upload in portal storage, or a file
     * that is already part of the website itself (a relative /documents/... path).
     */
    public function publicFileUrl(): ?string
    {
        if ($this->file_path) {
            return \Illuminate\Support\Facades\Storage::disk('public')->url($this->file_path);
        }

        return $this->static_path ?: null;
    }

    /** "PDF", "DOC", ... taken from the real file name (or the built-in path). */
    public function fileFormatLabel(): ?string
    {
        $name = $this->file_original_name ?: parse_url((string) $this->static_path, PHP_URL_PATH);
        $extension = strtoupper(pathinfo((string) $name, PATHINFO_EXTENSION));

        return $extension !== '' ? $extension : null;
    }

    public function getFileSizeLabelAttribute(): string
    {
        $bytes = $this->file_size_bytes ?? 0;
        if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024)    return round($bytes / 1024, 0) . ' KB';
        return $bytes . ' B';
    }
}
