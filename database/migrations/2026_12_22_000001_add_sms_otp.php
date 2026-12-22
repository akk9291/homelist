<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mobile number verification by SMS OTP (webtextsolution SMS panel, DLT route).
 * Gateway details live in Site Settings; OTP is off until an admin turns it on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $cols = [
                'sms_enabled' => fn () => $table->boolean('sms_enabled')->default(false),
                'sms_api_url' => fn () => $table->string('sms_api_url')->nullable(),
                'sms_username' => fn () => $table->string('sms_username')->nullable(),
                'sms_api_key' => fn () => $table->text('sms_api_key')->nullable(),
                'sms_sender_id' => fn () => $table->string('sms_sender_id', 20)->nullable(),
                'sms_route' => fn () => $table->string('sms_route', 40)->nullable(),
                'sms_template_id' => fn () => $table->string('sms_template_id', 40)->nullable(),
                'sms_otp_template' => fn () => $table->string('sms_otp_template', 500)->nullable(),
            ];
            foreach ($cols as $name => $add) {
                if (!Schema::hasColumn('settings', $name)) {
                    $add();
                }
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable()->after('phone');
            }
        });

        foreach (['property_submissions', 'property_requirements'] as $t) {
            if (Schema::hasTable($t) && !Schema::hasColumn($t, 'phone_verified_at')) {
                Schema::table($t, fn (Blueprint $table) => $table->timestamp('phone_verified_at')->nullable()->after('email'));
            }
        }

        if (!Schema::hasTable('phone_otps')) {
            Schema::create('phone_otps', function (Blueprint $table) {
                $table->id();
                $table->string('phone', 15)->index();
                $table->string('code_hash');
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('verified_at')->nullable();
                $table->string('ip', 45)->nullable()->index();
                $table->text('gateway_response')->nullable();
                $table->boolean('sent')->default(false);
                $table->timestamps();
            });
        }

        // Defaults from the DLT registration (the API key is entered by an admin in Site Settings)
        DB::table('settings')->update(array_filter([
            'sms_api_url' => DB::table('settings')->value('sms_api_url') ? null : 'https://sms.webtextsolution.com/sms-panel/api/http/index.php',
            'sms_username' => DB::table('settings')->value('sms_username') ? null : 'HOMELIST',
            'sms_sender_id' => DB::table('settings')->value('sms_sender_id') ? null : 'GBLPOP',
            'sms_route' => DB::table('settings')->value('sms_route') ? null : 'TRANS',
            'sms_template_id' => DB::table('settings')->value('sms_template_id') ? null : '1607100000000385048',
            'sms_otp_template' => DB::table('settings')->value('sms_otp_template') ? null
                : 'Your OTP is {#var#}. Use it to verify your mobile number on www.homelist.co.in Valid for 10 minutes. Do not share it. GBLPOP',
        ]));

        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_otps');
    }
};
