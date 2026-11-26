<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per visitor per day (India time). Unique visitors for any
     * period = distinct visitor_key in that date range; page views are summed.
     */
    public function up(): void
    {
        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->date('visit_date');
            $table->char('visitor_key', 40);
            $table->unsignedInteger('page_views')->default(1);
            $table->string('first_path', 255)->nullable();
            $table->string('referrer_host', 120)->nullable();
            $table->string('device', 10)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['visit_date', 'visitor_key']);
            $table->index('visitor_key');
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
