<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Business phone and WhatsApp: +91 98264 15006. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $values = ['contact_phone' => '+91 98264 15006', 'contact_whatsapp' => '+91 98264 15006'];
        if (Schema::hasColumn('settings', 'updated_at')) {
            $values['updated_at'] = now();
        }
        DB::table('settings')->update($values);

        foreach (['site_settings', 'settings', 'app_settings'] as $key) {
            Cache::forget($key);
        }
    }

    public function down(): void
    {
        //
    }
};
