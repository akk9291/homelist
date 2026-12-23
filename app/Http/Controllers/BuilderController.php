<?php

namespace App\Http\Controllers;

use App\Models\Builder;
use App\Models\BuilderProject;
use App\Models\Property;
use App\Services\PhoneOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

/** Builders & projects directory, builder and project pages, and builder sign-up. */
class BuilderController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'city' => (string) $request->query('city', ''),
            'builder' => (string) $request->query('builder', ''),
            'type' => (string) $request->query('type', ''),
            'status' => (string) $request->query('status', ''),
        ];
        if (!isset(BuilderProject::TYPE_GROUPS[$filters['type']])) {
            $filters['type'] = '';
        }
        if (!isset(BuilderProject::STATUSES[$filters['status']])) {
            $filters['status'] = '';
        }

        $builders = Builder::live()
            ->withCount(['projects as live_projects_count' => fn ($q) => $q->where('is_published', true)])
            ->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')
            ->get();

        $selectedBuilder = $filters['builder'] !== '' ? $builders->firstWhere('slug', $filters['builder']) : null;

        $projects = BuilderProject::live()
            ->with('builder')
            ->withCount(['properties as units_count' => fn ($q) => $q->where('published', true)])
            ->when($selectedBuilder, fn ($q) => $q->where('builder_id', $selectedBuilder->id))
            ->when($filters['city'] !== '', fn ($q) => $q->where('city', $filters['city']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->ofTypeGroup($filters['type'] ?: null)
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $filters['q']) . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('location', 'like', $like)
                    ->orWhereHas('builder', fn ($b) => $b->where('name', 'like', $like)));
            })
            ->orderByDesc('is_featured')
            ->orderBy(Builder::select('sort_order')->whereColumn('builders.id', 'builder_projects.builder_id'))
            ->orderBy('builder_id')->orderBy('sort_order')->orderBy('name')
            ->paginate(24)->withQueryString();

        $cities = Cache::remember('builder_project_cities', 600, fn () => BuilderProject::live()->whereNotNull('city')
            ->selectRaw('city, count(*) as n')->groupBy('city')->orderByDesc('n')->pluck('n', 'city')->all());

        $totals = [
            'builders' => $builders->count(),
            'projects' => BuilderProject::live()->count(),
            'cities' => count($cities),
        ];

        return view('builders.index', compact('builders', 'projects', 'cities', 'filters', 'selectedBuilder', 'totals'));
    }

    public function show(string $slug)
    {
        $builder = Builder::live()->where('slug', $slug)->firstOrFail();
        $projects = $builder->publishedProjects()
            ->withCount(['properties as units_count' => fn ($q) => $q->where('published', true)])
            ->get();

        $cities = $projects->pluck('city')->filter()->countBy()->sortDesc();
        $categories = $projects->map->tag()->countBy()->sortDesc();
        $units = Property::where('published', true)->whereIn('builder_project_id', $projects->pluck('id'))
            ->with(['city', 'state', 'type', 'status'])->latest('published_at')->take(6)->get();

        return view('builders.show', compact('builder', 'projects', 'cities', 'categories', 'units'));
    }

    public function project(string $slug)
    {
        $project = BuilderProject::live()->where('slug', $slug)->with('builder')->firstOrFail();
        BuilderProject::whereKey($project->id)->increment('views');

        $units = $project->properties()->where('published', true)
            ->with(['city', 'state', 'type', 'status'])->latest('published_at')->take(12)->get();
        $more = $project->builder->publishedProjects()->whereKeyNot($project->id)->take(6)->get();

        return view('builders.project', compact('project', 'units', 'more'));
    }

    public function create()
    {
        return view('builders.register', [
            'cities' => BuilderProject::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->filled('company_url')) { // honeypot
            return redirect()->route('builders.register.thanks');
        }

        $data = $request->validate([
            'company_name' => 'required|string|min:2|max:150',
            'contact_person' => 'required|string|max:100',
            'phone' => LeadFormController::PHONE_RULE,
            'email' => 'nullable|email|max:150',
            'city' => 'required|string|max:80',
            'website' => 'nullable|url|max:200',
            'since_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'rera_number' => 'nullable|string|max:80',
            'about' => 'nullable|string|max:3000',
            'projects' => 'nullable|string|max:3000',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'consent' => 'accepted',
        ], [
            'phone.regex' => 'Enter a valid mobile number.',
            'phone.min' => 'Enter a valid 10-digit mobile number.',
            'consent.accepted' => 'Please confirm that you represent this company.',
        ]);

        $verifiedAt = null;
        if (PhoneOtp::enabled()) {
            if (!PhoneOtp::isVerified($data['phone'])) {
                throw ValidationException::withMessages(['phone' => 'Please verify your mobile number with the OTP first.']);
            }
            PhoneOtp::forget($data['phone']);
            $verifiedAt = now();
        }

        $builder = Builder::create([
            'name' => $data['company_name'],
            'slug' => Builder::uniqueSlug($data['company_name']),
            'contact_person' => $data['contact_person'],
            'phone' => $data['phone'],
            'phone_verified_at' => $verifiedAt,
            'email' => $data['email'] ?? null,
            'city' => $data['city'],
            'website' => $data['website'] ?? null,
            'since_year' => $data['since_year'] ?? null,
            'rera_number' => $data['rera_number'] ?? null,
            'about' => $data['about'] ?? null,
            'logo' => $request->file('logo')?->store('builders', 'public'),
            'notes' => filled($data['projects'] ?? null) ? "Projects (from sign-up form):\n" . $data['projects'] : null,
            'status' => 'pending',
            'source' => 'self',
            'user_id' => $request->user()?->id,
            'sort_order' => 1000,
        ]);

        app(LeadFormController::class)->notify('New builder registration: ' . $builder->name, [
            'Company' => $builder->name,
            'Contact' => $builder->contact_person,
            'Mobile' => $builder->phone . ($verifiedAt ? ' (verified)' : ''),
            'Email' => $builder->email ?: '-',
            'City' => $builder->city,
            'Projects' => $data['projects'] ?? '-',
        ], url('/admin/builders/' . $builder->id . '/edit'));

        return redirect()->route('builders.register.thanks')->with('lead_name', $builder->contact_person);
    }

    public function thanks()
    {
        return view('leads.thanks', ['kind' => 'builder']);
    }
}
