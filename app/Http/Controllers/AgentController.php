<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Property;

class AgentController extends Controller
{
    public function show(int $id)
    {
        // Agents can be marked by the legacy `role` column, the Spatie "Agent"
        // role, or simply by having an agent profile. Accept any of them, so
        // profile links from the home page and listings don't 404.
        $agent = User::where('id', $id)
            ->where(function ($q) {
                $q->where('role', 'agent')
                    ->orWhereHas('agent')
                    ->orWhereHas('roles', fn ($r) => $r->where('name', 'Agent'));
            })
            ->with('agent')
            ->firstOrFail();

        $properties = Property::where('published', true)
            ->where('agent_id', $id)
            ->with(['type', 'status', 'city', 'state', 'media', 'images'])
            ->latest('published_at')
            ->paginate(12);

        $agentCities = \App\Models\City::whereHas('properties', fn ($q) => $q->where('published', true)->where('agent_id', $id))
            ->withCount(['properties' => fn ($q) => $q->where('published', true)->where('agent_id', $id)])
            ->orderByDesc('properties_count')
            ->take(5)
            ->get();

        return view('agents.show', compact('agent', 'properties', 'agentCities'));
    }
}
