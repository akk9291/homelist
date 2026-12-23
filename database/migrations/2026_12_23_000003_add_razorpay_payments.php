<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Razorpay payments for subscription plans. Keys live in Site Settings (encrypted);
 * Razorpay stays off until an admin enters them and turns it on.
 * Bank transfer details also move to Site Settings (off until filled in).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $cols = [
                'razorpay_enabled' => fn () => $table->boolean('razorpay_enabled')->default(false),
                'razorpay_key_id' => fn () => $table->string('razorpay_key_id', 60)->nullable(),
                'razorpay_key_secret' => fn () => $table->text('razorpay_key_secret')->nullable(),
                'razorpay_webhook_secret' => fn () => $table->text('razorpay_webhook_secret')->nullable(),
                'bank_transfer_enabled' => fn () => $table->boolean('bank_transfer_enabled')->default(false),
                'bank_details' => fn () => $table->text('bank_details')->nullable(),
            ];
            foreach ($cols as $name => $add) {
                if (!Schema::hasColumn('settings', $name)) {
                    $add();
                }
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'gateway_order_id')) {
                $table->string('gateway_order_id', 64)->nullable()->unique()->after('transaction_id');
            }
            if (!Schema::hasColumn('payments', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('payments', 'failure_reason')) {
                $table->string('failure_reason', 500)->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            foreach (['gateway_order_id', 'paid_at', 'failure_reason'] as $c) {
                if (Schema::hasColumn('payments', $c)) {
                    $c === 'gateway_order_id' ? $table->dropUnique(['gateway_order_id']) : null;
                    $table->dropColumn($c);
                }
            }
        });
        Schema::table('settings', function (Blueprint $table) {
            foreach (['razorpay_enabled', 'razorpay_key_id', 'razorpay_key_secret', 'razorpay_webhook_secret', 'bank_transfer_enabled', 'bank_details'] as $c) {
                if (Schema::hasColumn('settings', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
