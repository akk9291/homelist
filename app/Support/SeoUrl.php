<?php

namespace App\Support;

use App\Models\City;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Builds and parses the search-engine-friendly listing URLs:
 *
 *   /property-in-indore
 *   /property-for-sale-in-indore
 *   /commercial-property-in-indore
 *   /commercial-property-for-rent-in-indore
 *   /residential-property            (type, any city)
 *   /property-for-rent               (status, any city)
 */
class SeoUrl
{
    public const CACHE_KEY = 'seo_url_maps_v1';

    /** id => slug and slug => id maps for cities, types and statuses. */
    public static function maps(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, function () {
            $build = function ($models) {
                $byId = [];
                $bySlug = [];
                foreach ($models as $m) {
                    $slug = $m->slug ?: Str::slug($m->name);
                    $byId[$m->id] = ['slug' => $slug, 'name' => $m->name];
                    // First one wins if two records share a slug
                    $bySlug[$slug] ??= $m->id;
                }
                return ['id' => $byId, 'slug' => $bySlug];
            };

            return [
                'city' => $build(City::select('id', 'name', 'slug')->withCount(['properties' => fn ($q) => $q->where('published', true)])->orderByDesc('properties_count')->get()),
                'type' => $build(PropertyType::select('id', 'name', 'slug')->get()),
                'status' => $build(PropertyStatus::select('id', 'name', 'slug')->get()),
            ];
        });
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * URL for a combination of city / type / status ids (any may be null).
     */
    public static function listing($cityId = null, $typeId = null, $statusId = null, array $query = []): string
    {
        $maps = self::maps();
        $city = $cityId ? ($maps['city']['id'][$cityId]['slug'] ?? null) : null;
        $type = $typeId ? ($maps['type']['id'][$typeId]['slug'] ?? null) : null;
        $status = $statusId ? ($maps['status']['id'][$statusId]['slug'] ?? null) : null;

        if (!$city && !$type && !$status) {
            return route('properties.index', $query);
        }

        $slug = ($type ? $type . '-' : '') . 'property' . ($status ? '-' . $status : '') . ($city ? '-in-' . $city : '');
        $url = url('/' . $slug);

        // Drop empty values, and ?page=1 (same as no page)
        $query = array_filter($query, fn ($v, $k) => $v !== null && $v !== '' && !($k === 'page' && (int) $v <= 1), ARRAY_FILTER_USE_BOTH);

        return $query ? $url . '?' . http_build_query($query) : $url;
    }

    public static function city($cityId): string
    {
        return self::listing($cityId);
    }

    /**
     * Turn a slug like "commercial-property-for-rent-in-indore" back into ids.
     * Returns null when any part doesn't match a known city/type/status.
     */
    public static function parse(string $slug): ?array
    {
        $maps = self::maps();
        $cityId = $typeId = $statusId = null;

        if (str_contains($slug, '-in-')) {
            $pos = strrpos($slug, '-in-');
            $citySlug = substr($slug, $pos + 4);
            $slug = substr($slug, 0, $pos);
            $cityId = $maps['city']['slug'][$citySlug] ?? null;
            if (!$cityId) {
                return null;
            }
        }

        // What's left: [type-]property[-status]
        if (!preg_match('/^(?:(?<type>[a-z0-9-]+?)-)?property(?:-(?<status>[a-z0-9-]+))?$/', $slug, $m)) {
            return null;
        }

        if (!empty($m['type'])) {
            $typeId = $maps['type']['slug'][$m['type']] ?? null;
            if (!$typeId) {
                return null;
            }
        }
        if (!empty($m['status'])) {
            $statusId = $maps['status']['slug'][$m['status']] ?? null;
            if (!$statusId) {
                return null;
            }
        }

        if (!$cityId && !$typeId && !$statusId) {
            return null;
        }

        return [
            'city_id' => $cityId,
            'type_id' => $typeId,
            'status_id' => $statusId,
            'city' => $cityId ? $maps['city']['id'][$cityId]['name'] : null,
            'type' => $typeId ? $maps['type']['id'][$typeId]['name'] : null,
            'status' => $statusId ? $maps['status']['id'][$statusId]['name'] : null,
        ];
    }

    /**
     * Human heading for a combination, e.g. "Commercial property for rent in Indore".
     */
    public static function heading(?string $city, ?string $type, ?string $status): string
    {
        $type = $type ? Str::ucfirst(Str::lower($type)) . ' property' : 'Property';
        $status = $status ? ' ' . self::statusPhrase($status) : '';

        return trim($type . $status . ($city ? ' in ' . $city : ''));
    }

    /** "For Sale" -> "for sale", "Ready to move" -> "ready to move", "For P.G." -> "for PG" */
    public static function statusPhrase(string $status): string
    {
        $s = Str::lower($status);
        $s = str_replace(['p.g.', 'p.g'], 'PG', $s);

        return $s;
    }
}
