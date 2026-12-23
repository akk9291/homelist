<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\BlogPost;
use App\Models\Property;
use App\Support\SeoUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * XML sitemaps for Google / Bing, split so no file passes the 50,000 URL limit:
 *   /sitemap.xml                 index
 *   /sitemap-pages.xml           home, about, contact, blog, privacy..., builders and their projects
 *   /sitemap-locations.xml       every city / type / status landing page that has listings
 *   /sitemap-properties-1.xml    properties, 1,000 per file, with photos
 *   /sitemap-blog.xml            blog posts
 *   /sitemap-agents.xml          agent profiles
 */
class SitemapController extends Controller
{
    public const PER_FILE = 1000;
    protected const TTL = 21600; // 6 hours

    public function index()
    {
        $xml = Cache::remember('sitemap_index', self::TTL, function () {
            $files = ['sitemap-pages.xml', 'sitemap-locations.xml'];
            $count = Property::where('published', true)->count();
            for ($i = 1; $i <= max(1, (int) ceil($count / self::PER_FILE)); $i++) {
                $files[] = "sitemap-properties-{$i}.xml";
            }
            if ($this->hasBlog()) {
                $files[] = 'sitemap-blog.xml';
            }
            $files[] = 'sitemap-agents.xml';

            $lastmod = optional(Property::where('published', true)->max('updated_at'), fn ($d) => \Carbon\Carbon::parse($d)->toAtomString());

            $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
            foreach ($files as $file) {
                $out .= '  <sitemap><loc>' . e(url($file)) . '</loc>' . ($lastmod ? '<lastmod>' . $lastmod . '</lastmod>' : '') . "</sitemap>\n";
            }
            return $out . '</sitemapindex>';
        });

        return $this->xml($xml);
    }

    public function pages()
    {
        $xml = Cache::remember('sitemap_pages_v4', self::TTL, function () {
            $urls = [
                ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('properties.index'), 'priority' => '0.9', 'changefreq' => 'daily'],
                ['loc' => route('agents.index'), 'priority' => '0.7', 'changefreq' => 'weekly'],
                ['loc' => route('pages.emi'), 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['loc' => route('leads.property'), 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['loc' => route('leads.requirement'), 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['loc' => route('pages.about'), 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['loc' => route('pages.contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['loc' => route('pages.blog'), 'priority' => '0.6', 'changefreq' => 'weekly'],
                ['loc' => route('pages.privacy'), 'priority' => '0.2', 'changefreq' => 'yearly'],
                ['loc' => route('pages.terms'), 'priority' => '0.2', 'changefreq' => 'yearly'],
            ];
            if (Schema::hasTable('builders')) {
                $urls[] = ['loc' => route('builders.index'), 'priority' => '0.8', 'changefreq' => 'weekly'];
                $urls[] = ['loc' => route('builders.register'), 'priority' => '0.5', 'changefreq' => 'monthly'];
                foreach (\App\Models\Builder::live()->get(['slug', 'updated_at']) as $b) {
                    $urls[] = ['loc' => route('builders.show', $b->slug), 'lastmod' => $b->updated_at?->toAtomString(), 'priority' => '0.7', 'changefreq' => 'weekly'];
                }
                foreach (\App\Models\BuilderProject::live()->get(['slug', 'updated_at']) as $p) {
                    $urls[] = ['loc' => route('projects.show', $p->slug), 'lastmod' => $p->updated_at?->toAtomString(), 'priority' => '0.7', 'changefreq' => 'weekly'];
                }
            }
            return $this->urlset($urls);
        });

        return $this->xml($xml);
    }

    public function locations()
    {
        $xml = Cache::remember('sitemap_locations', self::TTL, function () {
            $rows = Property::where('published', true)
                ->select('city_id', 'property_type_id', 'property_status_id', DB::raw('COUNT(*) as c'), DB::raw('MAX(updated_at) as lastmod'))
                ->groupBy('city_id', 'property_type_id', 'property_status_id')
                ->get();

            // Every combination of city / type / status (each may be "any") that has at least one listing
            $combos = [];
            foreach ($rows as $r) {
                foreach ([$r->city_id, null] as $c) {
                    foreach ([$r->property_type_id, null] as $t) {
                        foreach ([$r->property_status_id, null] as $s) {
                            if (!$c && !$t && !$s) {
                                continue;
                            }
                            $key = ($c ?: 0) . '-' . ($t ?: 0) . '-' . ($s ?: 0);
                            $combos[$key]['ids'] = [$c, $t, $s];
                            $combos[$key]['count'] = ($combos[$key]['count'] ?? 0) + $r->c;
                            $combos[$key]['lastmod'] = max($combos[$key]['lastmod'] ?? '', (string) $r->lastmod);
                        }
                    }
                }
            }

            $maps = SeoUrl::maps();
            $urls = [];
            foreach ($combos as $combo) {
                [$c, $t, $s] = $combo['ids'];
                if (($c && !isset($maps['city']['id'][$c])) || ($t && !isset($maps['type']['id'][$t])) || ($s && !isset($maps['status']['id'][$s]))) {
                    continue;
                }
                $depth = (int) (bool) $c + (int) (bool) $t + (int) (bool) $s;
                $urls[] = [
                    'loc' => SeoUrl::listing($c, $t, $s),
                    'lastmod' => $combo['lastmod'] ? \Carbon\Carbon::parse($combo['lastmod'])->toAtomString() : null,
                    'changefreq' => 'daily',
                    'priority' => $depth === 1 ? '0.8' : ($depth === 2 ? '0.7' : '0.6'),
                ];
            }

            usort($urls, fn ($a, $b) => strcmp($b['priority'], $a['priority']));

            return $this->urlset($urls);
        });

        return $this->xml($xml);
    }

    public function properties(int $page)
    {
        abort_if($page < 1, 404);

        $xml = Cache::remember("sitemap_properties_{$page}", self::TTL, function () use ($page) {
            $properties = Property::where('published', true)
                ->with(['media', 'images'])
                ->orderBy('id')
                ->skip(($page - 1) * self::PER_FILE)
                ->take(self::PER_FILE)
                ->get(['id', 'slug', 'title', 'featured_image', 'updated_at']);

            if ($properties->isEmpty()) {
                return null;
            }

            $urls = $properties->map(fn (Property $p) => [
                'loc' => route('properties.show', $p->slug),
                'lastmod' => optional($p->updated_at)->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.7',
                // Real photos only, not the stock placeholder used when a listing has none
                'images' => array_slice(array_values(array_filter($p->galleryUrls(), fn ($u) => !str_contains($u, 'images.unsplash.com'))), 0, 5),
                'title' => $p->title,
            ])->all();

            return $this->urlset($urls, true);
        });

        abort_if($xml === null, 404);

        return $this->xml($xml);
    }

    public function blog()
    {
        abort_unless($this->hasBlog(), 404);

        $xml = Cache::remember('sitemap_blog', self::TTL, function () {
            $posts = BlogPost::where('is_published', true)
                ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
                ->get(['slug', 'updated_at', 'image']);

            return $this->urlset($posts->map(fn ($p) => [
                'loc' => route('pages.blog.show', $p->slug),
                'lastmod' => optional($p->updated_at)->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ])->all());
        });

        return $this->xml($xml);
    }

    public function agents()
    {
        $xml = Cache::remember('sitemap_agents', self::TTL, function () {
            $agents = Agent::whereHas('properties', fn ($q) => $q->where('published', true))
                ->whereHas('user')
                ->get(['user_id', 'updated_at']);

            return $this->urlset($agents->map(fn ($a) => [
                'loc' => route('agents.show', $a->user_id),
                'lastmod' => optional($a->updated_at)->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.5',
            ])->all());
        });

        return $this->xml($xml);
    }

    public function robots()
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /agent/',
            'Disallow: /checkout',
            'Disallow: /compare',
            'Disallow: /wishlist',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /email/',
            'Disallow: /auth/',
            'Disallow: /livewire/',
            'Disallow: /api/',
            'Disallow: /*?*sort=',
            '',
            'Sitemap: ' . url('sitemap.xml'),
        ];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    protected function hasBlog(): bool
    {
        return Schema::hasTable('blog_posts') && BlogPost::where('is_published', true)->exists();
    }

    protected function urlset(array $urls, bool $images = false): string
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . ($images ? ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"' : '') . ">\n";

        foreach ($urls as $u) {
            $out .= '  <url><loc>' . e($u['loc']) . '</loc>';
            if (!empty($u['lastmod'])) {
                $out .= '<lastmod>' . $u['lastmod'] . '</lastmod>';
            }
            if (!empty($u['changefreq'])) {
                $out .= '<changefreq>' . $u['changefreq'] . '</changefreq>';
            }
            if (!empty($u['priority'])) {
                $out .= '<priority>' . $u['priority'] . '</priority>';
            }
            foreach ($u['images'] ?? [] as $img) {
                if (str_starts_with($img, 'http')) {
                    $out .= '<image:image><image:loc>' . e($img) . '</image:loc></image:image>';
                }
            }
            $out .= "</url>\n";
        }

        return $out . '</urlset>';
    }

    protected function xml(string $xml)
    {
        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }
}
