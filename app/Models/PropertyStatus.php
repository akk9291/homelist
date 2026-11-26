<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyStatus extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function properties()
    {
        return $this->hasMany(Property::class, 'property_status_id');
    }

    public function seo()
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    protected static function booted(): void
    {
        // New or renamed slugs must show up in the SEO URLs right away
        static::saved(fn () => \App\Support\SeoUrl::forget());
        static::deleted(fn () => \App\Support\SeoUrl::forget());
    }
}
