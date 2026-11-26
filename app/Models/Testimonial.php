<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    protected $fillable = [
        'name', 'context', 'rating', 'message', 'photo', 'agent_id', 'email', 'phone',
        'source', 'is_approved', 'is_featured', 'approved_at', 'sort_order',
    ];

    protected $casts = [
        'rating' => 'integer',
        'is_approved' => 'boolean',
        'is_featured' => 'boolean',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Testimonial $t) {
            if ($t->isDirty('is_approved')) {
                $t->approved_at = $t->is_approved ? ($t->approved_at ?? now()) : null;
            }
        });
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? Property::publicUrl($this->photo) : null;
    }
}
