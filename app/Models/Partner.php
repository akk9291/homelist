<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Partner extends Model
{
    protected $fillable = ['name', 'logo', 'website', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function logoUrl(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        // Logos bundled with the site live in public/images; uploaded ones in storage
        return str_starts_with(ltrim($this->logo, '/'), 'images/') ? asset(ltrim($this->logo, '/')) : Property::publicUrl($this->logo);
    }
}
