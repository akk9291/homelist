<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The old WordPress site had already counted 351,508 visitors (19 Dec 2026).
 * The footer's all-time number starts from that and keeps counting.
 * Admins can change it in Site Settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'visitor_base_total')) {
                $table->unsignedBigInteger('visitor_base_total')->default(0);
            }
            if (!Schema::hasColumn('settings', 'visitor_base_views')) {
                $table->unsignedBigInteger('visitor_base_views')->default(0);
            }
        });

        DB::table('settings')->where('visitor_base_total', 0)->update(['visitor_base_total' => 351508]);

        foreach (['site_settings', 'visitor_stats_summary'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['visitor_base_total', 'visitor_base_views']);
        });
    }
};
