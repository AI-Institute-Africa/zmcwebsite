<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_authenticity_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_document_id')->unique();
            $table->unsignedBigInteger('application_id')->index();
            $table->string('doc_type', 100)->nullable();
            $table->string('risk', 10)->index();          // low | medium | high
            $table->unsignedSmallInteger('score')->default(0);
            $table->json('signals')->nullable();          // [{code, label, weight, source}]
            $table->boolean('ai_ran')->default(false);
            $table->text('ai_summary')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_authenticity_checks');
    }
};
