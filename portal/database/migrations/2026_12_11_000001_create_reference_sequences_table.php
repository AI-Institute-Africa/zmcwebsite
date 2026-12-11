<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Atomic counters for human-readable references (ZMC-AP3-2026-0001, AP6-2026-0001, ...).
 * See App\Support\ReferenceSequence. Rows are created on first use and seeded
 * from the highest reference already in the target table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reference_sequences')) {
            return;
        }

        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->string('prefix', 100)->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reference_sequences');
    }
};
