<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder as Query;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A builder / developer company with its projects. */
class Builder extends Model
{
    public const STATUSES = [
        'pending' => 'Waiting for approval',
        'approved' => 'Approved (live)',
        'rejected' => 'Rejected',
    ];

    protected $fillable = [
        'name', 'slug', 'logo', 'city', 'since_year', 'about', 'contact_person', 'phone', 'phone_verified_at',
        'email', 'website', 'address', 'rera_number', 'notes', 'status', 'source', 'is_featured', 'sort_order', 'user_id',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'since_year' => 'integer',
        'phone_verified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('builder_project_cities'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('builder_project_cities'));
        static::saving(function (Builder $builder) {
            if (blank($builder->slug)) {
                $builder->slug = static::uniqueSlug($builder->name, $builder->id);
            }
        });
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'builder';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    public function projects(): HasMany
    {
        return $this->hasMany(BuilderProject::class)->orderBy('sort_order')->orderBy('name');
    }

    public function publishedProjects(): HasMany
    {
        return $this->projects()->where('is_published', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeLive(Query $query): Query
    {
        return $query->where('status', 'approved');
    }

    public function logoUrl(): ?string
    {
        if (!$this->logo) {
            return null;
        }
        // Logos bundled with the site live in public/images; uploaded ones in storage
        return str_starts_with(ltrim($this->logo, '/'), 'images/') ? asset(ltrim($this->logo, '/')) : Property::publicUrl($this->logo);
    }

    /** Two letters for the placeholder when there is no logo, e.g. "MJ" for M. Jhaveri Group. */
    public function initials(): string
    {
        $name = preg_replace('/\s*\(.*\)\s*/', ' ', preg_replace('/^the\s+/i', '', $this->name));
        $words = collect(preg_split('/[\s.&-]+/', $name))
            ->filter(fn ($w) => $w !== '' && ctype_upper($w[0]))->values();
        if ($words->isEmpty()) {
            return Str::upper(Str::substr($this->name, 0, 2));
        }
        return Str::upper($words->count() > 1 ? Str::substr($words[0], 0, 1) . Str::substr($words[1], 0, 1) : Str::substr($words[0], 0, 2));
    }
}
