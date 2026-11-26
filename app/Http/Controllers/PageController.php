<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\BlogPost;
use App\Models\City;
use App\Models\Property;
use App\Models\TeamMember;
use Illuminate\Support\Facades\Schema;

class PageController extends Controller
{
    public function about()
    {
        $stats = [
            'properties' => Property::where('published', true)->count(),
            'agents' => Agent::has('user')->count(),
            'cities' => City::whereHas('properties', fn ($q) => $q->where('published', true))->count(),
        ];

        $topCities = City::withCount(['properties' => fn ($q) => $q->where('published', true)])
            ->orderByDesc('properties_count')
            ->take(6)
            ->get();

        $team = Schema::hasTable('team_members')
            ? TeamMember::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            : collect();

        return view('pages.about', compact('stats', 'topCities', 'team'));
    }

    public function emi()
    {
        return view('pages.emi-calculator');
    }

    public function contact()
    {
        return view('pages.contact');
    }

    public function privacy()
    {
        return view('pages.legal', ['page' => 'privacy']);
    }

    public function terms()
    {
        return view('pages.legal', ['page' => 'terms']);
    }

    public function blog()
    {
        $posts = $this->publishedPosts()->paginate(9);

        // Until real posts are published from the admin panel, show starter guides
        // that link to useful pages instead of dead "Read article" links.
        $guides = $posts->total() === 0 ? $this->starterGuides() : [];

        return view('pages.blog', compact('posts', 'guides'));
    }

    public function blogShow(string $slug)
    {
        $post = $this->publishedPosts()->where('slug', $slug)->firstOrFail();

        $related = $this->publishedPosts()
            ->where('id', '!=', $post->id)
            ->take(3)
            ->get();

        return view('pages.blog-show', compact('post', 'related'));
    }

    protected function publishedPosts()
    {
        if (!Schema::hasTable('blog_posts')) {
            return BlogPost::query()->whereRaw('1 = 0');
        }

        return BlogPost::with(['category', 'author'])
            ->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->latest('published_at')
            ->latest('id');
    }

    protected function starterGuides(): array
    {
        return [
            [
                'title' => 'First-time buyer checklist for Indore and Bhopal',
                'excerpt' => 'Budget, home-loan eligibility, RERA registration, and the documents to ask for before you pay a token amount.',
                'image' => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=800&q=75',
                'link' => route('properties.index', ['type' => 'residential']),
                'cta' => 'Browse homes',
            ],
            [
                'title' => 'How to judge a fair price per square foot',
                'excerpt' => 'Compare similar listings in the same locality, check the built-up vs carpet area, and use our EMI calculator on every listing.',
                'image' => 'https://images.unsplash.com/photo-1582407947304-fd86f028f716?auto=format&fit=crop&w=800&q=75',
                'link' => route('compare'),
                'cta' => 'Compare properties',
            ],
            [
                'title' => 'Buying a shop or office: what to check',
                'excerpt' => 'Footfall, road frontage, parking, and commercial approvals matter more than the asking price.',
                'image' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=800&q=75',
                'link' => route('properties.index', ['type' => 'commercial']),
                'cta' => 'Browse commercial',
            ],
        ];
    }
}
