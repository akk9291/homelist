<?php

namespace App\Imports\Wordpress;

use App\Models\Amenity;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyFloorPlan;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\State;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PDO;

/**
 * Brings properties from the old WordPress site (homelist.co.in) into this site,
 * straight from its database and uploads folder, which sit on the same hosting account.
 *
 * - New published WordPress properties are created here, with their photos copied
 *   (the WordPress files are never moved or changed).
 * - Optionally, properties edited in WordPress are updated here (fields only, not photos),
 *   and properties no longer published in WordPress are unpublished here.
 *
 * Fields are mapped the same way as the first import (PropertyImporter).
 */
class LiveSync
{
    private PDO $wp;
    private string $prefix = 'wp_';
    private string $uploadsDir;

    private array $statesMap = [];
    private array $citiesMap = [];
    private array $typesMap = [];
    private array $statusesMap = [];
    private array $amenitiesMap = [];
    private array $usersMap = [];

    public function __construct(?string $wpRoot = null)
    {
        $wpRoot = rtrim($wpRoot ?: (string) config('services.wordpress.root', '/home/u304681940/domains/homelist.co.in/public_html'), '/\\');
        $this->uploadsDir = $wpRoot . '/wp-content/uploads/';

        $configFile = $wpRoot . '/wp-config.php';
        $src = is_readable($configFile) ? file_get_contents($configFile) : null;
        if (!$src) {
            throw new \RuntimeException('The WordPress site was not found on this server (wp-config.php is not readable).');
        }
        $get = fn ($k) => preg_match("/define\(\s*['\"]" . $k . "['\"]\s*,\s*['\"](.*?)['\"]\s*\)/", $src, $m) ? stripcslashes($m[1]) : null;
        if (preg_match('/\$table_prefix\s*=\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $src, $m)) {
            $this->prefix = $m[1];
        }
        $host = $get('DB_HOST') ?: 'localhost';
        $port = null;
        if (str_contains($host, ':')) {
            [$host, $port] = explode(':', $host, 2);
        }
        $this->wp = new PDO(
            'mysql:host=' . $host . ($port ? ';port=' . $port : '') . ';dbname=' . $get('DB_NAME') . ';charset=utf8mb4',
            $get('DB_USER'),
            $get('DB_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }

    /** Counts for the admin screen and the dry run. */
    public function summary(): array
    {
        return [
            'wp_published' => (int) $this->one("SELECT COUNT(*) FROM {$this->prefix}posts WHERE post_type='property' AND post_status='publish'"),
            'missing' => count($this->missingIds()),
            'changed' => count($this->changedIds()),
            'gone' => count($this->goneIds()),
        ];
    }

    /** Published WordPress properties that are not on this site yet, oldest first. */
    public function missingIds(): array
    {
        $have = Property::whereNotNull('wp_property_id')->pluck('wp_property_id')->map(fn ($v) => (int) $v)->flip();
        return array_values(array_filter($this->publishedIds(), fn ($id) => !isset($have[$id])));
    }

    /** Properties on this site whose WordPress post was edited after the copy here was last updated. */
    public function changedIds(): array
    {
        $local = Property::whereNotNull('wp_property_id')->pluck('updated_at', 'wp_property_id');
        $ids = [];
        foreach ($this->wp->query("SELECT ID, post_modified FROM {$this->prefix}posts WHERE post_type='property' AND post_status='publish'") as $r) {
            $at = $local[(int) $r['ID']] ?? null;
            if ($at && \Carbon\Carbon::parse($r['post_modified'], config('app.timezone'))->gt($at)) {
                $ids[] = (int) $r['ID'];
            }
        }
        return $ids;
    }

    /** Published here, but no longer published in WordPress (deleted, hidden or back to draft). */
    public function goneIds(): array
    {
        $published = array_flip($this->publishedIds());
        return Property::whereNotNull('wp_property_id')->where('published', true)->pluck('wp_property_id')
            ->map(fn ($v) => (int) $v)->reject(fn ($id) => isset($published[$id]))->values()->all();
    }

    /**
     * Create (or, with $update, refresh) these WordPress properties here.
     * Stops after $seconds so a web request does not time out; returns what was done.
     */
    public function import(array $wpIds, bool $withImages = true, int $seconds = 0): array
    {
        $this->loadMaps();
        $done = ['created' => 0, 'updated' => 0, 'images' => 0, 'failed' => [], 'processed' => []];
        $start = microtime(true);

        $flag = property_exists(Property::class, 'skipMediaConversions');
        if ($flag) {
            Property::$skipMediaConversions = true; // keep the originals only, like the first import
        }
        try {
            Property::withoutSyncingToSearch(function () use ($wpIds, $withImages, $seconds, $start, &$done) {
                foreach ($wpIds as $wpId) {
                    if ($seconds && (microtime(true) - $start) > $seconds) {
                        break;
                    }
                    try {
                        [$property, $created] = $this->importOne((int) $wpId);
                        $done[$created ? 'created' : 'updated']++;
                        if ($created && $withImages) {
                            $done['images'] += $this->importImages($property);
                        }
                    } catch (\Throwable $e) {
                        $done['failed'][$wpId] = $e->getMessage();
                        Log::warning("WordPress sync failed for #{$wpId}: " . $e->getMessage());
                    }
                    $done['processed'][] = (int) $wpId;
                }
            });
        } finally {
            if ($flag) {
                Property::$skipMediaConversions = false;
            }
        }

        return $done;
    }

    /** Unpublish properties that are no longer published in WordPress. Nothing is deleted. */
    public function unpublishGone(): int
    {
        $ids = $this->goneIds();
        return $ids ? Property::whereIn('wp_property_id', $ids)->update(['published' => false, 'updated_at' => now()]) : 0;
    }

    /** @return array{0: Property, 1: bool} the property and whether it was new */
    private function importOne(int $wpId): array
    {
        $post = $this->row("SELECT * FROM {$this->prefix}posts WHERE ID = ? AND post_type = 'property'", [$wpId]);
        if (!$post) {
            throw new \RuntimeException('Not found in WordPress');
        }
        $meta = [];
        foreach ($this->rows("SELECT meta_key, meta_value FROM {$this->prefix}postmeta WHERE post_id = ?", [$wpId]) as $m) {
            $meta[$m['meta_key']] ??= $m['meta_value'];
        }
        $terms = [];
        foreach ($this->rows(
            "SELECT tt.taxonomy, t.name FROM {$this->prefix}term_relationships tr
             JOIN {$this->prefix}term_taxonomy tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
             JOIN {$this->prefix}terms t ON t.term_id = tt.term_id
             WHERE tr.object_id = ? ORDER BY tr.term_order, t.name", [$wpId]) as $t) {
            $terms[$t['taxonomy']][] = html_entity_decode($t['name'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $existing = Property::where('wp_property_id', $wpId)->first();

        $stateId = $this->stateId($terms['property-state'][0] ?? null);
        $cityId = $this->cityId($terms['property-city'][0] ?? null, $stateId);

        $lat = $lng = null;
        $loc = [];
        if (!empty($meta['real_estate_property_location']) && str_starts_with($meta['real_estate_property_location'], 'a:')) {
            $loc = @unserialize($meta['real_estate_property_location'], ['allowed_classes' => false]) ?: [];
            $coords = isset($loc['location']) ? explode(',', $loc['location']) : [];
            if (count($coords) === 2 && is_numeric(trim($coords[0])) && is_numeric(trim($coords[1]))) {
                [$lat, $lng] = [(float) trim($coords[0]), (float) trim($coords[1])];
            }
        }

        $video = trim((string) ($meta['real_estate_property_video_url'] ?? ''));
        $video = ($video !== '' && preg_match(Property::YOUTUBE_PATTERN, $video)) ? $video : null;

        $fields = [
            'agent_id' => $this->usersMap[(int) $post['post_author']] ?? $existing?->agent_id,
            'city_id' => $cityId,
            'state_id' => $stateId,
            'property_type_id' => $this->lookupId('type', $terms['property-type'][0] ?? null),
            'property_status_id' => $this->lookupId('status', $terms['property-status'][0] ?? null),
            'title' => html_entity_decode(trim($post['post_title']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'description' => trim((string) $post['post_content']),
            'price' => (float) ($meta['real_estate_property_price'] ?? 0),
            'bedrooms' => ($meta['real_estate_property_bedrooms'] ?? '') !== '' ? (int) $meta['real_estate_property_bedrooms'] : null,
            'bathrooms' => ($meta['real_estate_property_bathrooms'] ?? '') !== '' ? (int) $meta['real_estate_property_bathrooms'] : null,
            'area' => ($meta['real_estate_property_size'] ?? '') !== '' ? (int) $meta['real_estate_property_size'] : null,
            'facing' => $this->nullIfEmpty($meta['real_estate_facing'] ?? null),
            'ownership' => $this->nullIfEmpty($meta['real_estate_ownership'] ?? null),
            'furnishing' => $this->nullIfEmpty($meta['real_estate_furnishing'] ?? null),
            'address' => $this->nullIfEmpty($meta['real_estate_property_address'] ?? null) ?? $this->nullIfEmpty($loc['address'] ?? null),
            'latitude' => $lat,
            'longitude' => $lng,
            'featured_image' => $this->attachmentUrl((int) ($meta['_thumbnail_id'] ?? 0)),
            'published' => $post['post_status'] === 'publish',
            'published_at' => \Carbon\Carbon::parse($post['post_date']),
        ];
        if ($video || !$existing) {
            $fields['video_url'] = $video;
        }

        $property = DB::transaction(function () use ($existing, $wpId, $post, $fields, $terms, $meta) {
            if ($existing) {
                $existing->fill($fields)->save();
                $property = $existing;
            } else {
                $property = Property::create($fields + [
                    'wp_property_id' => $wpId,
                    'slug' => $this->uniqueSlug($post['post_name'] ?: Str::slug($fields['title']) ?: 'property-' . $wpId),
                ]);
            }

            $amenityIds = [];
            foreach ($terms['property-feature'] ?? [] as $name) {
                $slug = Str::slug($name);
                if ($slug === '') {
                    continue;
                }
                $this->amenitiesMap[$slug] ??= Amenity::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
                $amenityIds[] = $this->amenitiesMap[$slug];
            }
            $property->amenities()->sync(array_unique($amenityIds));

            $floors = $meta['real_estate_floors'] ?? '';
            if ($floors && str_starts_with($floors, 'a:')) {
                $floorData = @unserialize($floors, ['allowed_classes' => false]);
                $rows = collect(is_array($floorData) ? $floorData : [])->filter(fn ($f) => is_array($f) && !empty($f['real_estate_floor_name']));
                $property->floorPlans()->delete();
                foreach ($rows as $item) {
                    PropertyFloorPlan::create([
                        'property_id' => $property->id,
                        'name' => $item['real_estate_floor_name'],
                        'price' => !empty($item['real_estate_floor_price']) ? (float) $item['real_estate_floor_price'] : null,
                        'size' => !empty($item['real_estate_floor_size']) ? (int) $item['real_estate_floor_size'] : null,
                        'bedrooms' => !empty($item['real_estate_floor_bedrooms']) ? (int) $item['real_estate_floor_bedrooms'] : null,
                        'bathrooms' => !empty($item['real_estate_floor_bathrooms']) ? (int) $item['real_estate_floor_bathrooms'] : null,
                        'image' => is_array($item['real_estate_floor_image'] ?? null) ? ($item['real_estate_floor_image']['url'] ?? null) : null,
                        'description' => $item['real_estate_floor_description'] ?? null,
                    ]);
                }
            }

            return $property;
        });

        return [$property, !$existing];
    }

    /** Copy the featured photo and gallery from the WordPress uploads folder. Returns photos added. */
    private function importImages(Property $property): int
    {
        $count = 0;
        $thumbId = (int) $this->one("SELECT meta_value FROM {$this->prefix}postmeta WHERE post_id = ? AND meta_key = '_thumbnail_id'", [$property->wp_property_id]);
        $galleryIds = array_values(array_filter(array_map('intval', explode('|', (string) $this->one(
            "SELECT meta_value FROM {$this->prefix}postmeta WHERE post_id = ? AND meta_key = 'real_estate_property_images'", [$property->wp_property_id]
        )))));

        if ($thumbId && !$property->hasMedia('featured') && ($file = $this->attachmentFile($thumbId))) {
            $property->addMedia($file)->preservingOriginal()->toMediaCollection('featured');
            $count++;
        }

        foreach ($galleryIds as $attId) {
            $file = $this->attachmentFile($attId);
            if (!$file) {
                continue;
            }
            // Gallery photos live in the media library only; property_images is for photos agents upload
            $property->addMedia($file)->preservingOriginal()->toMediaCollection('gallery');
            $count++;
        }

        return $count;
    }

    private function attachmentFile(int $attId): ?string
    {
        if (!$attId) {
            return null;
        }
        $rel = $this->one("SELECT meta_value FROM {$this->prefix}postmeta WHERE post_id = ? AND meta_key = '_wp_attached_file'", [$attId]);
        if (!$rel || str_contains($rel, '..')) {
            return null;
        }
        $path = $this->uploadsDir . ltrim($rel, '/');
        return is_file($path) ? $path : null;
    }

    private function attachmentUrl(int $attId): ?string
    {
        if (!$attId) {
            return null;
        }
        $rel = $this->one("SELECT meta_value FROM {$this->prefix}postmeta WHERE post_id = ? AND meta_key = '_wp_attached_file'", [$attId]);
        return $rel ? 'https://homelist.co.in/wp-content/uploads/' . ltrim($rel, '/') : null;
    }

    private function loadMaps(): void
    {
        $this->usersMap = User::whereNotNull('wp_user_id')->pluck('id', 'wp_user_id')->mapWithKeys(fn ($id, $wp) => [(int) $wp => $id])->all();
        $this->statesMap = State::pluck('id', 'slug')->all();
        foreach (City::all(['id', 'state_id', 'slug']) as $c) {
            $this->citiesMap["{$c->state_id}:{$c->slug}"] = $c->id;
        }
        $this->typesMap = PropertyType::pluck('id', 'slug')->all();
        $this->statusesMap = PropertyStatus::pluck('id', 'slug')->all();
        $this->amenitiesMap = Amenity::pluck('id', 'slug')->all();
    }

    private function stateId(?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $slug = Str::slug($name);
        return $this->statesMap[$slug] ??= State::create(['name' => $name, 'slug' => $slug])->id;
    }

    private function cityId(?string $name, ?int $stateId): ?int
    {
        $name = trim((string) $name);
        if ($name === '' || !$stateId) {
            return null;
        }
        $slug = Str::slug($name);
        return $this->citiesMap["{$stateId}:{$slug}"] ??= City::create(['state_id' => $stateId, 'name' => $name, 'slug' => $slug])->id;
    }

    private function lookupId(string $kind, ?string $name): ?int
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }
        $slug = Str::slug($name);
        if ($kind === 'type') {
            return $this->typesMap[$slug] ??= PropertyType::create(['name' => $name, 'slug' => $slug])->id;
        }
        return $this->statusesMap[$slug] ??= PropertyStatus::create(['name' => $name, 'slug' => $slug])->id;
    }

    private function uniqueSlug(string $slug): string
    {
        $slug = Str::limit(Str::slug(urldecode($slug)) ?: 'property', 180, '');
        $base = $slug;
        for ($i = 1; Property::where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    private function publishedIds(): array
    {
        return array_map('intval', $this->wp->query("SELECT ID FROM {$this->prefix}posts WHERE post_type='property' AND post_status='publish' ORDER BY ID")->fetchAll(PDO::FETCH_COLUMN));
    }

    private function nullIfEmpty($v): ?string
    {
        $v = is_string($v) ? trim($v) : $v;
        return ($v === null || $v === '') ? null : (string) $v;
    }

    private function rows(string $sql, array $params = []): array
    {
        $st = $this->wp->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    private function row(string $sql, array $params = []): ?array
    {
        return $this->rows($sql, $params)[0] ?? null;
    }

    private function one(string $sql, array $params = [])
    {
        $st = $this->wp->prepare($sql);
        $st->execute($params);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }
}
