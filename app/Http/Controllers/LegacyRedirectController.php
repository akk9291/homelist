<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\Redirect;
use App\Models\User;
use App\Support\SeoUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Runs only when no other route matched. Keeps Google rankings from the old
 * WordPress site by 301-redirecting its URLs to the matching new pages, and
 * applies any redirects added in Admin -> Redirects.
 */
class LegacyRedirectController extends Controller
{
    public function __invoke(Request $request)
    {
        $path = '/' . trim($request->path(), '/');

        if ($target = $this->fromRedirectsTable($path)) {
            return redirect()->to($target['to'], $target['code']);
        }

        if ($to = $this->fromWordpressPattern($path, $request)) {
            return redirect()->to($to, 301);
        }

        abort(404);
    }

    protected function fromRedirectsTable(string $path): ?array
    {
        if (!Schema::hasTable('redirects')) {
            return null;
        }

        $candidates = array_unique([$path, $path . '/', ltrim($path, '/'), ltrim($path, '/') . '/', url($path), url($path) . '/']);

        $redirect = Redirect::where('is_active', true)->whereIn('from_url', $candidates)->first();
        if (!$redirect) {
            return null;
        }

        $to = Str::startsWith($redirect->to_url, ['http://', 'https://']) ? $redirect->to_url : url('/' . ltrim($redirect->to_url, '/'));

        return ['to' => $to, 'code' => in_array($redirect->http_code, [301, 302, 307, 308]) ? $redirect->http_code : 301];
    }

    protected function fromWordpressPattern(string $path, Request $request): ?string
    {
        $maps = SeoUrl::maps();
        $segments = array_values(array_filter(explode('/', $path)));
        $first = $segments[0] ?? '';
        $second = $segments[1] ?? null;

        switch ($first) {
            case 'property-city':
            case 'property-area':
            case 'property-state':
                $cityId = $second ? ($maps['city']['slug'][$second] ?? null) : null;
                return $cityId ? SeoUrl::listing($cityId) : route('properties.index');

            case 'property-type':
                $typeId = $second ? ($maps['type']['slug'][$second] ?? null) : null;
                // Old types like "villa" or "apartment" no longer exist: search for the word instead
                return $typeId ? SeoUrl::listing(null, $typeId) : route('properties.search', ['keyword' => Str::of((string) $second)->replace('-', ' ')->toString()]);

            case 'property-status':
                $statusId = $second ? ($maps['status']['slug'][$second] ?? null) : null;
                return $statusId ? SeoUrl::listing(null, null, $statusId) : route('properties.index');

            case 'property-label':
            case 'property-feature':
            case 'listings':
            case 'search-results':
            case 'advanced-search':
                return route('properties.index');

            case 'property':
                // Singular /property/{slug} from older permalinks
                if ($second && Property::where('slug', $second)->where('published', true)->exists()) {
                    return route('properties.show', $second);
                }
                return route('properties.index');

            case 'agent':
            case 'agents':
            case 'author':
                if ($second) {
                    $name = Str::of($second)->replace('-', ' ')->toString();
                    $user = User::whereRaw('LOWER(name) = ?', [Str::lower($name)])->first();
                    if ($user) {
                        return route('agents.show', $user->id);
                    }
                }
                return route('properties.index');

            case 'about-us':
            case 'about-homelist':
                return route('pages.about');

            case 'contact-us':
            case 'contact-homelist':
                return route('pages.contact');

            case 'privacy':
                return route('pages.privacy');

            case 'terms-and-conditions':
            case 'terms-of-use':
            case 'terms-conditions':
                return route('pages.terms');

            case 'category':
            case 'tag':
                return route('pages.blog');

            case 'wp-admin':
            case 'wp-login.php':
                return url('/admin');
        }

        // Old WordPress blog posts lived at /{slug}/: match a published blog post or property slug
        if (count($segments) === 1) {
            if (Schema::hasTable('blog_posts') && \App\Models\BlogPost::where('slug', $first)->where('is_published', true)->exists()) {
                return route('pages.blog.show', $first);
            }
            if (Property::where('slug', $first)->where('published', true)->exists()) {
                return route('properties.show', $first);
            }
        }

        // Old WordPress ?p=123 links to properties
        if ($request->filled('p') && is_numeric($request->p)) {
            $property = Property::where('wp_property_id', (int) $request->p)->where('published', true)->first();
            if ($property) {
                return route('properties.show', $property->slug);
            }
        }

        return null;
    }
}
