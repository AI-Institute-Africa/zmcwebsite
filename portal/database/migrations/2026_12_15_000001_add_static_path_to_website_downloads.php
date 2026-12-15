<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A download can point at a file that already lives on the public website
 * (e.g. /documents/zmc-organogram.pdf) instead of an upload in portal storage.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('website_downloads', 'static_path')) {
            Schema::table('website_downloads', function (Blueprint $table) {
                $table->string('static_path', 500)->nullable()->after('file_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('website_downloads', 'static_path')) {
            Schema::table('website_downloads', function (Blueprint $table) {
                $table->dropColumn('static_path');
            });
        }
    }
};
