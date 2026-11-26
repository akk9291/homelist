<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Let the inquiries table also hold Contact-page and agent-profile messages,
     * which are not tied to one property.
     */
    public function up(): void
    {
        Schema::table('property_inquiries', function (Blueprint $table) {
            $table->dropForeign(['property_id']);
        });

        Schema::table('property_inquiries', function (Blueprint $table) {
            $table->unsignedBigInteger('property_id')->nullable()->change();
            $table->foreign('property_id')->references('id')->on('properties')->onDelete('cascade');

            if (!Schema::hasColumn('property_inquiries', 'agent_id')) {
                $table->foreignId('agent_id')->nullable()->after('property_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('property_inquiries', 'subject')) {
                $table->string('subject')->nullable()->after('agent_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('property_inquiries', function (Blueprint $table) {
            if (Schema::hasColumn('property_inquiries', 'agent_id')) {
                $table->dropConstrainedForeignId('agent_id');
            }
            if (Schema::hasColumn('property_inquiries', 'subject')) {
                $table->dropColumn('subject');
            }
        });
    }
};
