<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\AgentRanking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * /agents: best agents this month, client testimonials (approved only),
 * a form to submit a testimonial, and the full agent directory.
 */
class AgentDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $topAgents = AgentRanking::thisMonth(3);

        $testimonials = \Illuminate\Support\Facades\Schema::hasTable('testimonials')
            ? Testimonial::approved()
                ->with('agent')
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->latest('approved_at')
                ->get()
            : collect();

        $ratingAvg = $testimonials->count() ? round($testimonials->avg('rating'), 1) : null;

        // Directory: search by name, filter by city where the agent has listings
        $cityId = (int) $request->input('city');
        $agents = AgentRanking::publicAgents()
            ->has('properties')
            ->when($request->filled('q'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . $request->input('q') . '%')))
            ->when($cityId, fn ($q) => $q->whereHas('properties', fn ($p) => $p->where('published', true)->where('city_id', $cityId)))
            ->orderByDesc('properties_count')
            ->paginate(24)
            ->withQueryString();

        // Main city of each agent on this page, for the cards
        $agentCities = DB::table('properties')
            ->join('cities', 'cities.id', '=', 'properties.city_id')
            ->whereIn('properties.agent_id', $agents->pluck('user_id'))
            ->where('properties.published', true)
            ->whereNull('properties.deleted_at')
            ->selectRaw('properties.agent_id, cities.name, COUNT(*) as c')
            ->groupBy('properties.agent_id', 'cities.name')
            ->orderByDesc('c')
            ->get()
            ->groupBy('agent_id')
            ->map(fn ($rows) => $rows->pluck('name')->take(2)->implode(', '));

        $cities = City::whereHas('properties', fn ($q) => $q->where('published', true))->orderBy('name')->get(['id', 'name']);

        $agentOptions = AgentRanking::publicAgents()->has('properties')->get()->sortBy(fn ($a) => $a->user?->name)->values();

        return view('agents.index', compact('topAgents', 'testimonials', 'ratingAvg', 'agents', 'agentCities', 'cities', 'agentOptions'));
    }

    public function storeTestimonial(Request $request)
    {
        // Honeypot: real people leave this hidden field empty
        if (filled($request->input('website'))) {
            return back()->with('success', 'Thank you! Your review has been sent for approval.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'context' => 'nullable|string|max:150',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|min:20|max:1500',
            'agent_id' => 'nullable|integer|exists:users,id',
            'email' => 'nullable|email|max:120',
            'phone' => 'nullable|string|max:20',
        ], [
            'message.min' => 'Please write at least a sentence or two (20 characters) about your experience.',
        ], [
            'context' => 'what you did',
            'agent_id' => 'agent',
        ]);

        Testimonial::create($data + ['source' => 'visitor', 'is_approved' => false]);

        try {
            $to = Setting::current()?->contact_email;
            if ($to) {
                app(\App\Services\NotificationService::class)->sendEmail(
                    $to,
                    'New testimonial waiting for approval',
                    '<p><strong>' . e($data['name']) . '</strong> (' . (int) $data['rating'] . '/5) wrote:</p><p>' . nl2br(e($data['message'])) . '</p><p><a href="' . url('/admin/testimonials') . '">Review it in the admin panel</a></p>'
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Testimonial notification failed: ' . $e->getMessage());
        }

        return redirect()->route('agents.index')->with('success', 'Thank you! Your review has been sent and will appear after approval.');
    }
}
