<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Post your Property" (owners, brokers and builders) and
 * "Post your Requirement" (buyers and tenants) forms on the public website.
 * Neither needs an account; both are leads for the Homelist team.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email', 120)->nullable();
            $table->string('user_type', 20)->default('owner');      // owner | broker | builder
            $table->string('purpose', 20)->default('sell');         // sell | rent | lease
            $table->string('category', 30)->default('residential'); // residential | commercial | industrial | agricultural | other
            $table->foreignId('property_type_id')->nullable()->constrained('property_types')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('locality', 160);
            $table->string('address', 255)->nullable();
            $table->unsignedBigInteger('expected_price')->nullable();
            $table->unsignedInteger('area_sqft')->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->text('description')->nullable();
            $table->json('photos')->nullable();
            $table->string('status', 20)->default('new');           // new | contacted | listed | rejected
            $table->text('admin_notes')->nullable();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('property_requirements', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->string('email', 120)->nullable();
            $table->string('looking_to', 20)->default('buy');       // buy | rent | lease | invest
            $table->string('property_kind', 30)->default('apartment');
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->string('locality', 160)->nullable();
            $table->string('budget', 30)->nullable();               // a range key, see PropertyRequirement::budgetOptions()
            $table->string('timeline', 20)->nullable();             // immediately | 1m | 1-3m | 3-6m | exploring
            $table->text('details')->nullable();
            $table->string('status', 20)->default('new');           // new | contacted | closed
            $table->text('admin_notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // The quick "Enquire" form only asks for name and phone
        if (Schema::hasTable('property_inquiries')) {
            Schema::table('property_inquiries', function (Blueprint $table) {
                $table->string('email')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('property_requirements');
        Schema::dropIfExists('property_submissions');
    }
};
