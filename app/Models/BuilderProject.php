<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder as Query;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** A project (township, tower, plotted colony...) by a builder. */
class BuilderProject extends Model
{
    public const STATUSES = [
        'coming_soon' => 'Coming soon',
        'under_construction' => 'Under construction',
        'ready_to_move' => 'Ready to move',
    ];

    /** Suggestions for the category field; any text is allowed. */
    public const CATEGORIES = [
        'Plots', 'Villas', 'Apartments', 'Row houses', 'Township', 'Commercial', 'Shops & offices',
        'Residential', 'Residential + Retail', 'Farm House', 'Industrial Plots', 'Warehousing',
    ];

    /** Groups for the filter on the listing page, matched against the category text. */
    public const TYPE_GROUPS = [
        'plots' => ['label' => 'Plots', 'title' => 'Plotted projects', 'match' => ['plot']],
        'apartments' => ['label' => 'Apartments & flats', 'title' => 'Apartment projects', 'match' => ['apartment', 'bhk', 'tower', 'residenc', 'condominium']],
        'villas' => ['label' => 'Villas & houses', 'title' => 'Villa projects', 'match' => ['villa', 'house', 'row']],
        'township' => ['label' => 'Townships', 'title' => 'Townships', 'match' => ['township']],
        'commercial' => ['label' => 'Commercial', 'title' => 'Commercial projects', 'match' => ['commercial', 'shop', 'office', 'retail', 'business', 'warehous', 'industrial', 'showroom']],
    ];

    protected $fillable = [
        'builder_id', 'name', 'slug', 'category', 'status', 'city', 'location', 'description', 'configurations',
        'price_from', 'price_to', 'rera_number', 'cover_image', 'gallery', 'brochure', 'video_url',
        'latitude', 'longitude', 'is_published', 'is_featured', 'sort_order',
    ];

    protected $casts = [
        'gallery' => 'array',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'price_from' => 'decimal:2',
        'price_to' => 'decimal:2',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => \Illuminate\Support\Facades\Cache::forget('builder_project_cities'));
        static::deleted(fn () => \Illuminate\Support\Facades\Cache::forget('builder_project_cities'));
        static::saving(function (BuilderProject $project) {
            if (blank($project->slug)) {
                $base = Str::slug($project->name) ?: 'project';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->when($project->id, fn ($q) => $q->whereKeyNot($project->id))->exists(); $i++) {
                    $slug = $base . '-' . $i;
                }
                $project->slug = $slug;
            }
        });
    }

    public function builder(): BelongsTo
    {
        return $this->belongsTo(Builder::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    /** Published projects of approved builders. */
    public function scopeLive(Query $query): Query
    {
        return $query->where('is_published', true)->whereHas('builder', fn ($q) => $q->where('status', 'approved'));
    }

    public function scopeOfTypeGroup(Query $query, ?string $group): Query
    {
        $match = self::TYPE_GROUPS[$group]['match'] ?? null;
        if (!$match) {
            return $query;
        }
        return $query->where(function ($q) use ($match) {
            foreach ($match as $word) {
                $q->orWhere('category', 'like', '%' . $word . '%');
            }
        });
    }

    /** The label on the card: the category, else the status, else "Project". */
    public function tag(): string
    {
        return $this->category ?: (self::STATUSES[$this->status] ?? 'Project');
    }

    /** Which TYPE_GROUPS key the category falls in (for the card icon), or null. */
    public function typeGroup(): ?string
    {
        $cat = strtolower((string) $this->category);
        if ($cat === '') {
            return null;
        }
        // Order matters: "Residential & Commercial Plots" is plots, "Apartments & Shops" is apartments
        if (str_contains($cat, 'commercial') && !str_contains($cat, 'plot')) {
            return 'commercial';
        }
        foreach (['plots', 'township', 'villas', 'apartments', 'commercial'] as $key) {
            foreach (self::TYPE_GROUPS[$key]['match'] as $word) {
                if (str_contains($cat, $word)) {
                    return $key;
                }
            }
        }
        return null;
    }

    public function statusLabel(): ?string
    {
        return self::STATUSES[$this->status] ?? null;
    }

    public function priceLabel(): ?string
    {
        $from = (float) $this->price_from;
        $to = (float) $this->price_to;
        if ($from <= 0 && $to <= 0) {
            return null;
        }
        if ($from > 0 && $to > $from) {
            return Property::shortInr($from) . ' – ' . Str::after(Property::shortInr($to), '₹');
        }
        return ($from > 0 ? 'From ' : 'Up to ') . Property::shortInr($from ?: $to);
    }

    public function coverUrl(): ?string
    {
        return Property::publicUrl($this->cover_image);
    }

    public function galleryUrls(): array
    {
        return collect($this->gallery ?: [])->map(fn ($p) => Property::publicUrl($p))->filter()->values()->all();
    }

    public function brochureUrl(): ?string
    {
        return Property::publicUrl($this->brochure);
    }

    public function mapQuery(): string
    {
        if ($this->latitude && $this->longitude) {
            return $this->latitude . ',' . $this->longitude;
        }
        return collect([$this->name, $this->location ?: $this->city])->filter()->implode(', ');
    }

    public function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($this->mapQuery());
    }

    public function directionsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($this->mapQuery());
    }

    public function mapEmbedUrl(): string
    {
        return 'https://maps.google.com/maps?q=' . rawurlencode($this->mapQuery()) . '&z=14&output=embed';
    }

    public function youtubeId(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) {
            return $url;
        }
        return preg_match(Property::YOUTUBE_PATTERN, $url, $m) ? $m[1] : null;
    }

    public function youtubeEmbedUrl(): ?string
    {
        $id = $this->youtubeId();
        return $id ? 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&modestbranding=1' : null;
    }
}
