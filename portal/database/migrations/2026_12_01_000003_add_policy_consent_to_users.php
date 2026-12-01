<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'policies_accepted_at')) {
                $table->timestamp('policies_accepted_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'policies_version')) {
                $table->string('policies_version', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['policies_accepted_at', 'policies_version']);
        });
    }
};
