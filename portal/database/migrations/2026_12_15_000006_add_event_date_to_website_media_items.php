<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('website_media_items') && !Schema::hasColumn('website_media_items', 'event_date')) {
            Schema::table('website_media_items', function (Blueprint $table) {
                $table->date('event_date')->nullable()->after('location');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('website_media_items') && Schema::hasColumn('website_media_items', 'event_date')) {
            Schema::table('website_media_items', function (Blueprint $table) {
                $table->dropColumn('event_date');
            });
        }
    }
};
