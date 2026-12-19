<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builder and partner logos from the old WordPress site, for the home page strip.
 * Logo files ship with the code in public/images/partners/.
 */
return new class extends Migration
{
    private array $partners = [
        ['M. Jhaveri Group', 'images/partners/m-jhaveri-group.png', ['M Jhaveri', 'M. Jhaveri', 'M Jhaveri Group']],
        ['RBD', 'images/partners/rbd.png', []],
        ['Tricone', 'images/partners/tricone.png', []],
        ['Empire', 'images/partners/empire.png', []],
        ['Global Properties', 'images/partners/global-properties.png', []],
        ['Om Lalji Construction', 'images/partners/om-lalji-construction.png', ['OM Lalji Construction']],
        ['Silversoft', 'images/partners/silversoft.png', []],
    ];

    public function up(): void
    {
        if (!Schema::hasTable('partners')) {
            return;
        }

        $now = now();
        foreach ($this->partners as $i => [$name, $logo, $aliases]) {
            $existing = DB::table('partners')->whereIn('name', array_merge([$name], $aliases))->first();
            if ($existing) {
                $update = ['name' => $name, 'sort_order' => $i + 1, 'updated_at' => $now];
                if (empty($existing->logo)) {
                    $update['logo'] = $logo;
                }
                DB::table('partners')->where('id', $existing->id)->update($update);
            } else {
                DB::table('partners')->insert([
                    'name' => $name, 'logo' => $logo, 'sort_order' => $i + 1, 'is_active' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        // Partners without a logo go after the ones with logos
        DB::table('partners')->whereNull('logo')->orWhere('logo', '')->update(['sort_order' => 50]);
        Cache::forget('home_partners');
    }

    public function down(): void
    {
        DB::table('partners')->where('logo', 'like', 'images/partners/%')->delete();
    }
};
