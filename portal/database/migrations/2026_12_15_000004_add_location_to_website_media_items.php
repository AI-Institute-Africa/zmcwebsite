<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_media_items') && !Schema::hasColumn('website_media_items', 'location')) {
            Schema::table('website_media_items', function (Blueprint $table) {
                $table->string('location', 200)->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('website_media_items') && Schema::hasColumn('website_media_items', 'location')) {
            Schema::table('website_media_items', function (Blueprint $table) {
                $table->dropColumn('location');
            });
        }
    }
};
