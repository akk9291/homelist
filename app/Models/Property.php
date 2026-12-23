<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Property extends Model implements HasMedia
{
    use HasFactory, SoftDeletes, Searchable, InteractsWithMedia;

    protected $fillable = [
        'wp_property_id',
        'agent_id',
        'builder_project_id',
        'city_id',
        'state_id',
        'property_type_id',
        'property_status_id',
        'title',
        'slug',
        'description',
        'video_url',
        'price',
        'bedrooms',
        'bathrooms',
        'area',
        'facing',
        'ownership',
        'furnishing',
        'address',
        'latitude',
        'longitude',
        'featured_image',
        'views',
        'featured',
        'published',
        'published_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'bedrooms' => 'integer',
        'bathrooms' => 'integer',
        'area' => 'integer',
        'views' => 'integer',
        'featured' => 'boolean',
        'published' => 'boolean',
        'published_at' => 'datetime',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    // Spatie Media Library conversions
    /** Set while importing from WordPress: keep the original photos only, without thumbnails. */
    public static bool $skipMediaConversions = false;

    public function registerMediaConversions(Media $media = null): void
    {
        if (static::$skipMediaConversions || (app()->runningInConsole() && str_contains(implode(' ', $_SERVER['argv'] ?? []), 'import:'))) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->width(400)
            ->height(300)
            ->sharpen(10)
            ->performOnCollections('gallery', 'featured');

        $this->addMediaConversion('large')
            ->width(1200)
            ->height(800)
            ->performOnCollections('gallery', 'featured');
    }

    // Searchable array for Laravel Scout / Meilisearch
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'price' => (float) $this->price,
            'bedrooms' => (int) $this->bedrooms,
            'bathrooms' => (int) $this->bathrooms,
            'area' => (int) $this->area,
            'facing' => $this->facing,
            'ownership' => $this->ownership,
            'furnishing' => $this->furnishing,
            'address' => $this->address,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'featured' => (bool) $this->featured,
            'published' => (bool) $this->published,
            'state' => $this->state?->name,
            'city' => $this->city?->name,
            'type' => $this->type?->name,
            'status' => $this->status?->name,
            'amenities' => $this->amenities->pluck('name')->toArray(),
        ];
    }

    public function shouldBeSearchable(): bool
    {
        return $this->published;
    }

    // Relationships
    public function agent()
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function builderProject()
    {
        return $this->belongsTo(BuilderProject::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id');
    }

    public function type()
    {
        return $this->belongsTo(PropertyType::class, 'property_type_id');
    }

    public function status()
    {
        return $this->belongsTo(PropertyStatus::class, 'property_status_id');
    }

    public function images()
    {
        return $this->hasMany(PropertyImage::class, 'property_id');
    }

    public function floorPlans()
    {
        return $this->hasMany(PropertyFloorPlan::class, 'property_id');
    }

    public function amenities()
    {
        return $this->belongsToMany(Amenity::class, 'property_amenity');
    }

    public function inquiries()
    {
        return $this->hasMany(PropertyInquiry::class, 'property_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'property_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class, 'property_id');
    }

    public function customFieldValues()
    {
        return $this->hasMany(PropertyCustomFieldValue::class, 'property_id');
    }

    public function getCustomFieldValue(string $slug)
    {
        $valueRecord = $this->customFieldValues()
            ->whereHas('customField', function ($query) use ($slug) {
                $query->where('slug', $slug);
            })->first();

        return $valueRecord ? $valueRecord->value : null;
    }

    public function seo()
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * Plain-SQL keyword search across title, description, address, city and type.
     * Works without any external search server.
     */
    public function scopeKeyword($query, ?string $keyword)
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return $query;
        }

        $terms = array_filter(preg_split('/\s+/', $keyword));

        foreach ($terms as $term) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $term) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('address', 'like', $like)
                    ->orWhereHas('city', fn ($c) => $c->where('name', 'like', $like))
                    ->orWhereHas('type', fn ($t) => $t->where('name', 'like', $like));
            });
        }

        return $query;
    }

    /**
     * Best available image URL for cards and headers.
     */
    public function coverUrl(string $conversion = 'thumb'): string
    {
        $url = $this->getFirstMediaUrl('featured', $conversion) ?: $this->getFirstMediaUrl('featured');

        if (!$url && $this->featured_image) {
            $url = static::publicUrl($this->featured_image);
        }

        // WordPress properties with gallery photos but no main photo
        if (!$url) {
            $url = $this->getFirstMediaUrl('gallery', $conversion) ?: $this->getFirstMediaUrl('gallery');
        }

        // Fall back to the first gallery photo uploaded from the agent dashboard
        if (!$url && $this->relationLoaded('images') && $this->images->isNotEmpty()) {
            $url = static::publicUrl($this->images->sortBy('sort_order')->first()->image);
        }

        return $url ?: 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?auto=format&fit=crop&w=900&q=80';
    }

    /**
     * Stored image paths come in three shapes: full URLs (WordPress import),
     * "/storage/properties/..." (agent dashboard) and "properties/..." (admin).
     */
    public static function publicUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
            return $path;
        }
        $path = ltrim($path, '/');

        return asset(str_starts_with($path, 'storage/') ? $path : 'storage/' . $path);
    }

    /**
     * All gallery image URLs (featured first), for the detail page viewer.
     */
    public function galleryUrls(): array
    {
        $urls = [$this->coverUrl('large')];
        foreach ($this->getMedia('gallery') as $media) {
            $urls[] = $media->hasGeneratedConversion('large') ? $media->getUrl('large') : $media->getUrl();
        }
        // Photos uploaded from the agent dashboard live in property_images
        foreach ($this->images->sortBy('sort_order') as $image) {
            if ($url = static::publicUrl($image->image)) {
                $urls[] = $url;
            }
        }

        return array_values(array_unique($urls));
    }

    /**
     * Short Indian price, e.g. ₹85 L, ₹1.25 Cr. Zero means "price on request".
     */
    public function getPriceLabelAttribute(): string
    {
        return static::shortInr((float) $this->price);
    }

    /**
     * Full Indian-grouped price, e.g. ₹1,25,00,000.
     */
    public function getPriceFullAttribute(): string
    {
        return (float) $this->price > 0 ? '₹' . static::indianNumber((float) $this->price) : 'Price on request';
    }

    public static function shortInr(float $amount): string
    {
        if ($amount <= 0) {
            return 'Price on request';
        }
        if ($amount >= 10000000) {
            return '₹' . rtrim(rtrim(number_format($amount / 10000000, 2), '0'), '.') . ' Cr';
        }
        if ($amount >= 100000) {
            return '₹' . rtrim(rtrim(number_format($amount / 100000, 2), '0'), '.') . ' L';
        }

        return '₹' . static::indianNumber($amount);
    }

    public static function indianNumber(float $amount): string
    {
        $whole = (string) (int) round($amount);
        if (strlen($whole) <= 3) {
            return $whole;
        }
        $last3 = substr($whole, -3);
        $rest = substr($whole, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);

        return $rest . ',' . $last3;
    }

    /**
     * Scope a query to filter by custom field values.
     */
    public function scopeWithCustomFieldFilters($query, array $filters)
    {
        if (empty($filters)) {
            return $query;
        }

        foreach ($filters as $slug => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $query->whereHas('customFieldValues', function ($q) use ($slug, $value) {
                $q->whereHas('customField', function ($sq) use ($slug) {
                    $sq->where('slug', $slug);
                });

                if (is_array($value)) {
                    $q->where(function ($sub) use ($value) {
                        foreach ($value as $val) {
                            $sub->orWhere('value', $val)
                                ->orWhere('value', 'like', '%' . json_encode($val) . '%');
                        }
                    });
                } else {
                    $q->where(function ($sub) use ($value) {
                        $sub->where('value', $value)
                            ->orWhere('value', 'like', '%' . json_encode($value) . '%');
                    });
                }
            });
        }

        return $query;
    }

    /** Regex for the YouTube links we accept (watch, youtu.be, shorts, embed, live). */
    public const YOUTUBE_PATTERN = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/|v/)|youtu\.be/|youtube-nocookie\.com/embed/)([A-Za-z0-9_-]{11})~i';

    /** The 11-character YouTube video id from video_url, or null. */
    public function youtubeId(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) {
            return $url;
        }
        return preg_match(self::YOUTUBE_PATTERN, $url, $m) ? $m[1] : null;
    }

    public function youtubeEmbedUrl(bool $autoplay = false): ?string
    {
        $id = $this->youtubeId();
        return $id ? 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&modestbranding=1' . ($autoplay ? '&autoplay=1' : '') : null;
    }

    public function youtubeThumbnail(): ?string
    {
        $id = $this->youtubeId();
        return $id ? 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg' : null;
    }
}
