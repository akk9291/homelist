<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Builders imported from WordPress that already have a logo in public/images/partners. */
return new class extends Migration
{
    private array $logos = [
        'm-jhaveri-group' => 'images/partners/m-jhaveri-group.png',
        'rbd-infra-radhika-builders-developers' => 'images/partners/rbd.png',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('builders')) {
            return;
        }
        foreach ($this->logos as $slug => $logo) {
            DB::table('builders')->where('slug', $slug)->whereNull('logo')->update(['logo' => $logo, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('builders')->whereIn('logo', array_values($this->logos))->update(['logo' => null]);
    }
};
