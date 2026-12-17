<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $fillable = [
        'reference_number',
        'category_id',
        'idempotency_key',
        'type',
        'full_name',
        'email',
        'phone',
        'subject',
        'message',
        'attachment_path',
        'attachment_original_name',
        'attachment_mime',
        'status',
        'internal_notes',
        'handled_by',
        'handled_at',
        'claimed_at',
        'response_sent_at',
        // Appeal payment tracking
        'payment_ref',
        'payment_proof_path',
        'payment_proof_original_name',
        'payment_proof_mime',
        'payment_status',
        'payment_approved_by',
        'payment_approved_at',
        'paynow_poll_url',
        'payment_currency',
        'payment_amount',
        'priority',
        'response_due_at',
        'first_responded_at',
    ];

    protected $casts = [
        'handled_at'          => 'datetime',
        'claimed_at'          => 'datetime',
        'response_sent_at'    => 'datetime',
        'payment_approved_at' => 'datetime',
        'payment_amount' => 'decimal:2',
        'response_due_at' => 'datetime',
        'first_responded_at' => 'datetime',
    ];

    public function category()
    {
        return $this->belongsTo(AppealCategory::class, 'category_id');
    }

    public function communications()
    {
        return $this->hasMany(AppealCommunication::class, 'complaint_id');
    }

    public function appealPayments()
    {
        return $this->hasMany(AppealPayment::class, 'complaint_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /** Human-friendly reference used in emails, PDFs and the register. */
    public function reference(): string
    {
        if ($this->reference_number) {
            return $this->reference_number;
        }

        $prefix = $this->type === 'appeal' ? 'AP' : 'COMP';

        return $prefix . '-' . ($this->created_at?->format('Ymd') ?? now()->format('Ymd'))
            . '-' . str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user && $this->handled_by && (int) $this->handled_by === (int) $user->id;
    }

    /**
     * Claim an unowned case for the given officer. The update is atomic so two
     * officers opening the same case at the same time cannot both win it.
     *
     * @return bool true when the officer owns the case after this call.
     */
    public function claimBy(User $user): bool
    {
        if ($this->handled_by) {
            return $this->isOwnedBy($user);
        }

        $claimed = static::whereKey($this->getKey())
            ->whereNull('handled_by')
            ->update([
                'handled_by' => $user->id,
                'claimed_at' => now(),
                'updated_at' => now(),
            ]);

        $this->refresh();

        return $claimed > 0 || $this->isOwnedBy($user);
    }
}
