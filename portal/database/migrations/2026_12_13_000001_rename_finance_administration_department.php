<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('website_page_people')) {
            return;
        }

        $now = now();

        DB::table('website_page_people')
            ->where('page_key', 'secretariat')
            ->whereIn('department', ['Finance, Administration & HR', 'Finance, Administration and HR'])
            ->update(['department' => 'Finance and Administration', 'updated_at' => $now]);

        DB::table('website_page_people')
            ->where('page_key', 'secretariat')
            ->where(function ($query) {
                $query->where('name', 'like', '%Finance, Administration and HR%')
                    ->orWhere('name', 'like', '%Finance, Administration & HR%');
            })
            ->update(['name' => 'Director — Finance and Administration', 'updated_at' => $now]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('website_page_people')) {
            return;
        }

        DB::table('website_page_people')
            ->where('page_key', 'secretariat')
            ->where('department', 'Finance and Administration')
            ->update(['department' => 'Finance, Administration & HR', 'updated_at' => now()]);

        DB::table('website_page_people')
            ->where('page_key', 'secretariat')
            ->where('name', 'Director — Finance and Administration')
            ->update(['name' => 'Director — Finance, Administration and HR', 'updated_at' => now()]);
    }
};
