<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Client reviews: added by admin, or submitted by visitors and shown only after approval
        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('context', 150)->nullable();      // e.g. "Bought a 3 BHK in Vijay Nagar, Indore"
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('message');
            $table->string('photo')->nullable();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete(); // agent who helped
            $table->string('email', 120)->nullable();         // never shown publicly
            $table->string('phone', 20)->nullable();          // never shown publicly
            $table->string('source', 10)->default('admin');   // admin | visitor
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_featured')->default(false);   // shown on the home page
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['is_approved', 'is_featured']);
        });

        // Developer / builder partners for the home page logo strip
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('logo')->nullable();
            $table->string('website')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Team members for the About page
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('designation', 100)->nullable();
            $table->string('photo')->nullable();
            $table->text('bio')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('linkedin')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('partners')->insert([
            ['name' => 'M Jhaveri', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Skye Group', 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        // The three quotes that were hard-coded on the old home page. Saved as
        // NOT approved: approve them in Admin -> Testimonials only if they are real.
        DB::table('testimonials')->insert([
            ['name' => 'Manoj Deshmukh', 'context' => 'Bought in Bhopal', 'rating' => 5, 'message' => 'Finding a commercial property that checked all our boxes seemed impossible until we used this portal. The filters let us narrow down by location and facing in minutes.', 'source' => 'admin', 'is_approved' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Archana Sharma', 'context' => 'Bought in Indore', 'rating' => 5, 'message' => 'Talking to the agent directly kept everything transparent. We closed on a duplex in Indore three weeks after we started browsing, and the photos matched the house.', 'source' => 'admin', 'is_approved' => false, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Sandeep Joshi', 'context' => 'Rented in Nagpur', 'rating' => 5, 'message' => 'The WhatsApp button let us clear doubts about a listing the same evening. City-wise listing counts helped us decide where to look first.', 'source' => 'admin', 'is_approved' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('testimonials');
    }
};
