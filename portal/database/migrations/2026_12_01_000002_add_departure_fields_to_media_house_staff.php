<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_house_staff', function (Blueprint $table) {
            $table->date('left_on')->nullable()->after('role');
            $table->string('left_reason', 40)->nullable()->after('left_on'); // resigned, dismissed, contract_ended, retired, other
            $table->text('left_note')->nullable()->after('left_reason');
            $table->timestamp('left_reported_at')->nullable()->after('left_note');
            $table->foreignId('left_reported_by')->nullable()->after('left_reported_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media_house_staff', function (Blueprint $table) {
            $table->dropConstrainedForeignId('left_reported_by');
            $table->dropColumn(['left_on', 'left_reason', 'left_note', 'left_reported_at']);
        });
    }
};
