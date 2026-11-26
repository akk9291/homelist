<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    protected $fillable = ['name', 'designation', 'photo', 'bio', 'phone', 'email', 'linkedin', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function photoUrl(): ?string
    {
        return $this->photo ? Property::publicUrl($this->photo) : null;
    }
}
