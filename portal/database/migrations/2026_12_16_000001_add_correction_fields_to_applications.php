<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('applications') && !Schema::hasColumn('applications', 'correction_fields')) {
            Schema::table('applications', function (Blueprint $table) {
                // Form fields / documents ZMC staff flagged when returning an application for correction.
                $table->json('correction_fields')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('applications') && Schema::hasColumn('applications', 'correction_fields')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropColumn('correction_fields');
            });
        }
    }
};
