<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Advisory result of the automatic tamper / AI-generation check on an uploaded
 * document. It never rejects an application; officers review flagged items.
 */
class DocumentAuthenticityCheck extends Model
{
    protected $fillable = [
        'application_document_id',
        'application_id',
        'doc_type',
        'risk',
        'score',
        'signals',
        'ai_ran',
        'ai_summary',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'signals' => 'array',
        'ai_ran' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(ApplicationDocument::class, 'application_document_id');
    }

    public function isFlagged(): bool
    {
        return in_array($this->risk, ['medium', 'high'], true);
    }
}
