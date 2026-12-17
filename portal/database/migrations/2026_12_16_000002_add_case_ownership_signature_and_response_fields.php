<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Single-owner case handling and signed responses.
 *
 * - complaints.claimed_at: when the first eligible officer claimed the case.
 * - complaints.response_sent_at: when the final response was sent back.
 * - appeal_communications.signature: signer name, designation and signature image.
 * - users.signature_path: a staff member's reusable signature image.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('complaints')) {
            if (!Schema::hasColumn('complaints', 'claimed_at')) {
                Schema::table('complaints', fn (Blueprint $table) => $table->timestamp('claimed_at')->nullable()->after('handled_by'));
            }
            if (!Schema::hasColumn('complaints', 'response_sent_at')) {
                Schema::table('complaints', fn (Blueprint $table) => $table->timestamp('response_sent_at')->nullable()->after('claimed_at'));
            }
        }

        if (Schema::hasTable('appeal_communications') && !Schema::hasColumn('appeal_communications', 'signature')) {
            Schema::table('appeal_communications', fn (Blueprint $table) => $table->json('signature')->nullable()->after('attachments'));
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'signature_path')) {
            Schema::table('users', fn (Blueprint $table) => $table->string('signature_path')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('complaints')) {
            foreach (['response_sent_at', 'claimed_at'] as $column) {
                if (Schema::hasColumn('complaints', $column)) {
                    Schema::table('complaints', fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
        if (Schema::hasTable('appeal_communications') && Schema::hasColumn('appeal_communications', 'signature')) {
            Schema::table('appeal_communications', fn (Blueprint $table) => $table->dropColumn('signature'));
        }
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'signature_path')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('signature_path'));
        }
    }
};
