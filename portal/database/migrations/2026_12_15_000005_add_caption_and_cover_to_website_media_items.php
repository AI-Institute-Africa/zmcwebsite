<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('website_media_items')) {
            return;
        }
        if (!Schema::hasColumn('website_media_items', 'caption')) {
            Schema::table('website_media_items', function (Blueprint $table) {
                $table->string('caption', 300)->nullable()->after('description');
            });
        }
        if (!Schema::hasColumn('website_media_items', 'is_cover')) {
            Schema::table('website_media_items', function (Blueprint $table) {
                $table->boolean('is_cover')->default(false)->after('is_published');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('website_media_items')) {
            return;
        }
        foreach (['caption', 'is_cover'] as $column) {
            if (Schema::hasColumn('website_media_items', $column)) {
                Schema::table('website_media_items', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
