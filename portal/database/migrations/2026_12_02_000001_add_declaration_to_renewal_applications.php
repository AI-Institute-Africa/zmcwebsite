<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('renewal_applications', function (Blueprint $table) {
            if (!Schema::hasColumn('renewal_applications', 'declaration')) {
                // AP5 contact person, signatory, Editor/Publisher endorsement and the declaration itself.
                $table->json('declaration')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('renewal_applications', function (Blueprint $table) {
            if (Schema::hasColumn('renewal_applications', 'declaration')) {
                $table->dropColumn('declaration');
            }
        });
    }
};
