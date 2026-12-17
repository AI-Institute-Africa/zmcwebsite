<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks the two applicant emails for media house registration so they are
 * sent once: the payment confirmation and the certificate soft copy.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('applications')) {
            return;
        }

        if (!Schema::hasColumn('applications', 'payment_confirmation_email_sent_at')) {
            Schema::table('applications', fn (Blueprint $table) => $table->timestamp('payment_confirmation_email_sent_at')->nullable());
        }
        if (!Schema::hasColumn('applications', 'certificate_email_sent_at')) {
            Schema::table('applications', fn (Blueprint $table) => $table->timestamp('certificate_email_sent_at')->nullable());
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('applications')) {
            return;
        }
        foreach (['certificate_email_sent_at', 'payment_confirmation_email_sent_at'] as $column) {
            if (Schema::hasColumn('applications', $column)) {
                Schema::table('applications', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
