<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\State;
use App\Models\Partner;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke(\Illuminate\Http\Request $request)
    {
        // Old WordPress links like /?p=123 point to a property's WordPress id
        if ($request->filled('p') && is_numeric($request->query('p'))) {
            $legacy = Property::where('wp_property_id', (int) $request->query('p'))->where('published', true)->first();
            if ($legacy) {
                return redirect()->route('properties.show', $legacy->slug, 301);
            }
        }

        $relations = ['type', 'status', 'city', 'state', 'media', 'images'];

        $featuredProperties = Property::where('published', true)
            ->where('featured', true)
            ->with($relations)
            ->latest('published_at')
            ->take(6)
            ->get();

        $recentProperties = Property::where('published', true)
            ->with($relations)
            ->latest('published_at')
            ->take(8)
            ->get();

        $types = PropertyType::withCount(['properties' => fn ($q) => $q->where('published', true)])
            ->orderByDesc('properties_count')
            ->get();

        $statuses = PropertyStatus::all();
        $states = State::orderBy('name')->get();
        $cities = City::orderBy('name')->get();

        $popularCities = City::withCount(['properties' => fn ($q) => $q->where('published', true)])
            ->orderByDesc('properties_count')
            ->take(4)
            ->get();

        // Hide admin/staff accounts from the public "agents" list
        $agents = Agent::with('user')
            ->withCount(['properties' => fn ($q) => $q->where('published', true)])
            ->whereHas('user', function ($q) {
                $q->where(fn ($r) => $r->whereNull('role')->orWhere('role', '!=', 'admin'))
                    ->whereDoesntHave('roles', fn ($r) => $r->whereIn('name', ['Super Admin', 'Admin', 'Content Manager']));
            })
            ->orderByDesc('properties_count')
            ->take(4)
            ->get();

        // Real photos for the type and city tiles, taken from a recent listing in each
        $heroUrl = optional($featuredProperties->first() ?? $recentProperties->first())->coverUrl('large');
        $used = array_filter([$heroUrl]);
        $coverFor = function (string $column, $id) use (&$used) {
            $candidates = Property::where('published', true)
                ->where($column, $id)
                ->where(fn ($q) => $q->whereNotNull('featured_image')->where('featured_image', '!=', '')->orWhereHas('media'))
                ->with(['media', 'images'])
                ->orderByDesc('featured')
                ->latest('published_at')
                ->take(6)
                ->get();

            foreach ($candidates as $candidate) {
                $url = $candidate->coverUrl('large');
                if (!in_array($url, $used, true)) {
                    $used[] = $url;
                    return $url;
                }
            }

            return $candidates->first()?->coverUrl('large');
        };
        $typeCovers = $types->take(6)->mapWithKeys(fn ($t) => [$t->id => $coverFor('property_type_id', $t->id)]);
        $cityCovers = $popularCities->mapWithKeys(fn ($c) => [$c->id => $coverFor('city_id', $c->id)]);

        $stats = [
            'properties' => Property::where('published', true)->count(),
            'agents' => Agent::has('user')->count(),
            'cities' => City::has('properties')->count(),
        ];

        $partners = Schema::hasTable('partners')
            ? Partner::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()
            : collect();

        $testimonials = Schema::hasTable('testimonials')
            ? Testimonial::approved()->with('agent')
                ->orderByDesc('is_featured')->orderBy('sort_order')->latest('approved_at')
                ->take(3)->get()
            : collect();

        return view('home', compact(
            'partners',
            'testimonials',
            'featuredProperties',
            'recentProperties',
            'types',
            'statuses',
            'states',
            'cities',
            'popularCities',
            'agents',
            'stats',
            'typeCovers',
            'cityCovers'
        ));
    }
}
