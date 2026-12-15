<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('website_magazine_issues')) {
            return;
        }

        Schema::create('website_magazine_issues', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('issue_label', 120)->nullable();      // e.g. "Issue 3 - December 2026"
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();            // cover image on the public disk
            $table->string('file_path')->nullable();             // PDF on the public disk
            $table->string('file_original_name')->nullable();
            $table->unsignedBigInteger('file_size_bytes')->nullable();
            $table->string('external_url', 2048)->nullable();    // optional "read online" link (e.g. Issuu)
            $table->integer('display_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['is_published', 'published_at']);
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_magazine_issues');
    }
};
