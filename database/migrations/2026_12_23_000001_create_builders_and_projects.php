<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Builders (developers) and their projects, as on the old WordPress page
 * /builders-projects-in-indore-jaipur/. The 11 builders and their projects
 * from that page are imported from database/data/wp_builders.json.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('builders')) {
            Schema::create('builders', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('logo')->nullable();
                $table->string('city')->nullable();
                $table->unsignedSmallInteger('since_year')->nullable();
                $table->text('about')->nullable();
                $table->string('contact_person')->nullable();
                $table->string('phone', 20)->nullable();
                $table->timestamp('phone_verified_at')->nullable();
                $table->string('email')->nullable();
                $table->string('website')->nullable();
                $table->string('address')->nullable();
                $table->string('rera_number')->nullable();
                $table->text('notes')->nullable(); // admin only; also holds what a builder wrote when registering
                $table->string('status', 20)->default('approved')->index(); // pending, approved, rejected
                $table->string('source', 20)->default('admin'); // admin, wordpress, self
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('builder_projects')) {
            Schema::create('builder_projects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('builder_id')->constrained('builders')->cascadeOnDelete();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('category')->nullable(); // Plots, Villas, Apartments, Commercial, Township...
                $table->string('status', 30)->nullable()->index(); // coming_soon, under_construction, ready_to_move
                $table->string('city')->nullable()->index();
                $table->string('location')->nullable();
                $table->text('description')->nullable();
                $table->string('configurations')->nullable(); // e.g. 2, 3 BHK; 1000-2400 sq ft plots
                $table->decimal('price_from', 14, 2)->nullable();
                $table->decimal('price_to', 14, 2)->nullable();
                $table->string('rera_number')->nullable();
                $table->string('cover_image')->nullable();
                $table->json('gallery')->nullable();
                $table->string('brochure')->nullable();
                $table->string('video_url')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->boolean('is_published')->default(true);
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedInteger('views')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('properties') && !Schema::hasColumn('properties', 'builder_project_id')) {
            Schema::table('properties', function (Blueprint $table) {
                $table->foreignId('builder_project_id')->nullable()->after('agent_id')->constrained('builder_projects')->nullOnDelete();
            });
        }

        if (Schema::hasTable('property_inquiries') && !Schema::hasColumn('property_inquiries', 'builder_project_id')) {
            Schema::table('property_inquiries', function (Blueprint $table) {
                $table->foreignId('builder_project_id')->nullable()->after('property_id')->constrained('builder_projects')->nullOnDelete();
            });
        }

        $this->importWordPress();
    }

    private function importWordPress(): void
    {
        $file = database_path('data/wp_builders.json');
        if (!File::exists($file) || DB::table('builders')->exists()) {
            return;
        }

        $statusTags = ['coming soon' => 'coming_soon', 'ongoing' => 'under_construction'];
        $now = now();
        $usedSlugs = [];

        foreach (json_decode(File::get($file), true) ?: [] as $i => $b) {
            $since = preg_match('/since (\d{4})|founded in (\d{4})/i', $b['about'], $m) ? (int) ($m[1] ?: $m[2]) : null;
            $cities = collect($b['projects'])->pluck(3)->filter()->countBy()->sortDesc();

            $builderId = DB::table('builders')->insertGetId([
                'name' => $b['name'],
                'slug' => Str::slug($b['name']),
                'city' => $cities->keys()->first(),
                'since_year' => $since,
                'about' => $b['about'],
                'status' => 'approved',
                'source' => 'wordpress',
                'sort_order' => $i + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($b['projects'] as $j => [$tag, $name, $location, $city]) {
                $status = $statusTags[strtolower($tag)] ?? null;
                $slug = Str::slug($name);
                if (isset($usedSlugs[$slug]) || in_array($slug, ['business-park', 'garden-homes'], true)) {
                    $slug = Str::slug($name . ' ' . preg_replace('/\s*\(.*\)$/', '', $b['name']));
                }
                $usedSlugs[$slug] = true;

                DB::table('builder_projects')->insert([
                    'builder_id' => $builderId,
                    'name' => $name,
                    'slug' => $slug,
                    'category' => $status ? null : $tag,
                    'status' => $status,
                    'city' => $city ?: null,
                    'location' => $location ?: null,
                    'is_published' => true,
                    'sort_order' => $j + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('property_inquiries', 'builder_project_id')) {
            Schema::table('property_inquiries', fn (Blueprint $t) => $t->dropConstrainedForeignId('builder_project_id'));
        }
        if (Schema::hasColumn('properties', 'builder_project_id')) {
            Schema::table('properties', fn (Blueprint $t) => $t->dropConstrainedForeignId('builder_project_id'));
        }
        Schema::dropIfExists('builder_projects');
        Schema::dropIfExists('builders');
    }
};
