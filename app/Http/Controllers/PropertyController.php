<?php

namespace App\Http\Controllers;

use App\Models\Amenity;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertyInquiry;
use App\Models\PropertyStatus;
use App\Models\PropertyType;
use App\Models\State;
use App\Support\SeoUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PropertyController extends Controller
{
    public const SORTS = [
        'newest' => 'Newest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'popular' => 'Most viewed',
    ];

    public function index(Request $request)
    {
        return $this->listing($request);
    }

    public function search(Request $request)
    {
        return $this->listing($request);
    }

    /**
     * SEO landing pages such as /commercial-property-for-rent-in-indore.
     */
    public function landing(Request $request, string $slug)
    {
        $parsed = SeoUrl::parse($slug);
        abort_if(!$parsed, 404);

        $request->merge(array_filter([
            'city_id' => $parsed['city_id'],
            'type_id' => $parsed['type_id'],
            'status_id' => $parsed['status_id'],
        ]));

        return $this->listing($request, $parsed);
    }

    /**
     * Search URLs that only filter by city / type / status (from the home page
     * search, old links, footer) are permanently redirected to the clean URL,
     * so Google sees one address per page.
     */
    protected function cleanUrlRedirect(Request $request)
    {
        $params = collect($request->query())->filter(fn ($v) => is_array($v) ? count(array_filter($v)) : ($v !== null && $v !== ''));
        $allowed = ['city_id', 'type_id', 'status_id', 'type', 'status', 'page'];

        if ($params->isEmpty() || $params->keys()->diff($allowed)->isNotEmpty()) {
            return null;
        }

        $maps = SeoUrl::maps();
        $typeId = $params->get('type_id') ?: ($params->has('type') ? ($maps['type']['slug'][$params->get('type')] ?? null) : null);
        $statusId = $params->get('status_id') ?: ($params->has('status') ? ($maps['status']['slug'][$params->get('status')] ?? null) : null);
        $cityId = $params->get('city_id');

        // Unknown ids/slugs: let the normal page handle it
        if (($cityId && !isset($maps['city']['id'][$cityId])) || ($typeId && !isset($maps['type']['id'][$typeId])) || ($statusId && !isset($maps['status']['id'][$statusId]))) {
            return null;
        }
        if (($params->has('type') && !$typeId) || ($params->has('status') && !$statusId)) {
            return null;
        }
        if (!$cityId && !$typeId && !$statusId) {
            return null;
        }

        return redirect()->to(SeoUrl::listing($cityId, $typeId, $statusId, ['page' => $params->get('page')]), 301);
    }

    /**
     * One listing/search page for every filter combination, so /properties and
     * /search always behave the same.
     */
    protected function listing(Request $request, ?array $landing = null)
    {
        if (!$landing && ($redirect = $this->cleanUrlRedirect($request))) {
            return $redirect;
        }

        $builder = Property::where('published', true)
            ->with(['type', 'status', 'city', 'state', 'media', 'images'])
            ->keyword($request->input('keyword'))
            ->withCustomFieldFilters((array) $request->input('custom_fields', []));

        // Slug filters used by the category tiles and quick links
        if ($request->filled('type')) {
            $builder->whereHas('type', fn ($q) => $q->where('slug', $request->type));
        }
        if ($request->filled('status')) {
            $builder->whereHas('status', fn ($q) => $q->where('slug', $request->status));
        }

        foreach (['state_id' => 'state_id', 'city_id' => 'city_id', 'type_id' => 'property_type_id', 'status_id' => 'property_status_id'] as $param => $column) {
            if ($request->filled($param)) {
                $builder->where($column, (int) $request->input($param));
            }
        }

        if ($request->filled('price_min')) {
            $builder->where('price', '>=', (float) $request->price_min);
        }
        if ($request->filled('price_max')) {
            $builder->where('price', '<=', (float) $request->price_max);
        }
        // "3" means 3 or more — what people mean when they pick a bedroom count
        if ($request->filled('bedrooms')) {
            $builder->where('bedrooms', '>=', (int) $request->bedrooms);
        }
        if ($request->filled('bathrooms')) {
            $builder->where('bathrooms', '>=', (int) $request->bathrooms);
        }

        foreach ((array) $request->input('amenities', []) as $amenityId) {
            $builder->whereHas('amenities', fn ($q) => $q->where('amenities.id', (int) $amenityId));
        }

        $sort = array_key_exists($request->input('sort'), self::SORTS) ? $request->input('sort') : 'newest';
        match ($sort) {
            'price_asc' => $builder->orderBy('price'),
            'price_desc' => $builder->orderByDesc('price'),
            'popular' => $builder->orderByDesc('views'),
            default => $builder->orderByDesc('featured')->latest('published_at')->latest('id'),
        };

        $stats = $landing ? $this->landingStats(clone $builder) : null;

        $properties = $builder->paginate(12)->withQueryString();

        // Past the last page of a landing page: send to page 1 instead of an empty page
        if ($landing && $properties->isEmpty() && $properties->currentPage() > 1) {
            return redirect()->to(SeoUrl::listing($landing['city_id'], $landing['type_id'], $landing['status_id']), 301);
        }

        return view('properties.index', [
            'properties' => $properties,
            'types' => PropertyType::orderBy('name')->get(),
            'statuses' => PropertyStatus::all(),
            'states' => State::orderBy('name')->get(),
            'cities' => City::orderBy('name')->get(),
            'amenities' => Amenity::orderBy('name')->get(),
            'sorts' => self::SORTS,
            'sort' => $sort,
            'seo' => $this->seoContext($request, $properties, $landing, $stats),
        ]);
    }

    /**
     * Price range, average rate and count for a landing page's intro and FAQ.
     * The range uses the 5th–95th percentile so a few mistyped prices
     * (₹300, ₹700 Cr) don't produce silly numbers.
     */
    protected function landingStats($builder): array
    {
        // toBase() applies the soft-delete scope; drop ordering for the aggregates
        $base = $builder->toBase()->cloneWithout(['orders', 'limit', 'offset'])->cloneWithoutBindings(['order']);
        $sub = fn () => DB::query()->fromSub($base, 'p');

        $total = (int) $sub()->count();
        $priced = $sub()->where('price', '>=', 1000);
        $pricedCount = (int) (clone $priced)->count();

        $min = $max = 0.0;
        if ($pricedCount) {
            $low = (int) floor(($pricedCount - 1) * 0.05);
            $high = (int) floor(($pricedCount - 1) * 0.95);
            $min = (float) (clone $priced)->orderBy('price')->offset($low)->limit(1)->value('price');
            $max = (float) (clone $priced)->orderBy('price')->offset($high)->limit(1)->value('price');
        }

        // Average rate per sq ft, ignoring rows where price/area is clearly not a sale price
        $rate = (float) $sub()->where('price', '>=', 100000)->where('area', '>=', 100)
            ->selectRaw('AVG(price / area) as r')->value('r');

        return ['total' => $total, 'min' => $min, 'max' => $max, 'rate' => $rate];
    }

    /** Title, description, canonical, robots, breadcrumbs, related links and FAQ for the listing page. */
    protected function seoContext(Request $request, $properties, ?array $landing, ?array $stats): array
    {
        $siteName = optional(\App\Models\Setting::current())->site_name ?: 'Homelist';
        $page = $properties->currentPage();
        $pageSuffix = $page > 1 ? ' - Page ' . $page : '';

        if (!$landing) {
            // Plain /properties is indexable; filtered searches are not (they'd be thin duplicates)
            $filtered = collect($request->except(['page']))->filter(fn ($v) => is_array($v) ? count(array_filter($v)) : ($v !== null && $v !== ''))->isNotEmpty();

            return [
                'landing' => false,
                'title' => ($filtered ? 'Search results' : 'Properties for sale and rent') . $pageSuffix . ' | ' . $siteName,
                'description' => 'Browse ' . number_format($properties->total()) . ' verified homes, plots, shops and offices for sale and rent. Filter by city, budget and type, and contact agents directly.',
                'canonical' => route('properties.index', $page > 1 && !$filtered ? ['page' => $page] : []),
                'robots' => $filtered ? 'noindex, follow' : 'index, follow',
                'h1' => null,
                'intro' => null,
                'breadcrumbs' => [],
                'links' => [],
                'faqs' => [],
            ];
        }

        $heading = SeoUrl::heading($landing['city'], $landing['type'], $landing['status']);
        $total = $stats['total'];
        $range = $stats['min'] > 0
            ? ($stats['min'] == $stats['max'] ? 'at ' . Property::shortInr($stats['min']) : 'from ' . Property::shortInr($stats['min']) . ' to ' . Property::shortInr($stats['max']))
            : null;

        $noun = $landing['type'] ? Str::lower($landing['type']) . ' ' . Str::plural('property', $total) : Str::plural('property', $total);
        $where = $landing['city'] ? ' in ' . $landing['city'] : '';
        $statusText = $landing['status'] ? ' ' . SeoUrl::statusPhrase($landing['status']) : '';

        $intro = $total
            ? 'Browse ' . number_format($total) . ' ' . $noun . $statusText . $where . ($range ? ', priced ' . $range : '') . '. Every listing shows the price, area and photos, and you can contact the agent directly.'
            : 'There are no ' . $noun . $statusText . $where . ' listed right now. Try a nearby city or another property type below.';

        $title = $heading . ($total ? ' - ' . number_format($total) . ' listings' : '') . $pageSuffix . ' | ' . $siteName;
        // e.g. "227 commercial properties for rent in Indore, priced from ₹25,000 to ₹6 L. Verified listings…"
        $description = Str::ucfirst(Str::limit(
            ($total ? number_format($total) . ' ' : '') . $noun . $statusText . $where
            . ($range ? ', priced ' . $range : '')
            . '. Verified listings with photos, prices and direct agent contact on ' . $siteName . '.',
            158
        ));

        // Breadcrumbs: Home > City > Type in city > this page
        $crumbs = [['name' => 'Home', 'url' => route('home')], ['name' => 'Properties', 'url' => route('properties.index')]];
        if ($landing['city']) {
            $crumbs[] = ['name' => $landing['city'], 'url' => SeoUrl::listing($landing['city_id'])];
            if ($landing['type'] && $landing['status']) {
                $crumbs[] = ['name' => SeoUrl::heading($landing['city'], $landing['type'], null), 'url' => SeoUrl::listing($landing['city_id'], $landing['type_id'])];
            }
        }
        if (end($crumbs)['url'] !== SeoUrl::listing($landing['city_id'], $landing['type_id'], $landing['status_id'])) {
            $crumbs[] = ['name' => $heading, 'url' => SeoUrl::listing($landing['city_id'], $landing['type_id'], $landing['status_id'])];
        }

        $faqs = [];
        if ($total) {
            $faqs[] = ['q' => 'How many ' . $noun . $statusText . ' are available' . $where . '?', 'a' => 'There are currently ' . number_format($total) . ' ' . $noun . $statusText . ' listed' . $where . ' on ' . $siteName . '. New listings are added every week.'];
            if ($range) {
                $faqs[] = ['q' => 'What is the price range of ' . $noun . $where . '?', 'a' => 'Listed prices range ' . $range . ', depending on location, size and amenities.'];
            }
            if ($stats['rate'] > 0) {
                $faqs[] = ['q' => 'What is the average price per sq ft' . $where . '?', 'a' => 'Based on current listings, the average asking rate is about ₹' . Property::indianNumber($stats['rate']) . ' per sq ft. Actual rates vary by locality and project.'];
            }
            $faqs[] = ['q' => 'How do I contact the owner or agent?', 'a' => 'Open any listing and use the WhatsApp, Call or inquiry form to reach the listing agent directly. ' . $siteName . ' does not charge buyers for inquiries.'];
        }

        return [
            'landing' => true,
            'title' => $title,
            'description' => $description,
            'canonical' => SeoUrl::listing($landing['city_id'], $landing['type_id'], $landing['status_id'], ['page' => $page]),
            'robots' => $total ? 'index, follow' : 'noindex, follow',
            'h1' => $heading,
            'intro' => $page === 1 ? $intro : null,
            'breadcrumbs' => $crumbs,
            'links' => $this->relatedLinks($landing),
            'faqs' => $page === 1 ? $faqs : [],
        ];
    }

    /** Internal links to neighbouring landing pages, with live counts. */
    protected function relatedLinks(array $landing): array
    {
        $groups = [];
        $published = fn () => Property::query()->where('published', true);

        if ($landing['city_id']) {
            $byType = $published()->where('city_id', $landing['city_id'])
                ->when($landing['status_id'], fn ($q) => $q->where('property_status_id', $landing['status_id']))
                ->whereNotNull('property_type_id')
                ->select('property_type_id', DB::raw('COUNT(*) as c'))->groupBy('property_type_id')->orderByDesc('c')->get();
            $groups['By property type in ' . $landing['city']] = $byType
                ->filter(fn ($r) => $r->property_type_id != $landing['type_id'])
                ->map(fn ($r) => ['name' => SeoUrl::heading($landing['city'], SeoUrl::maps()['type']['id'][$r->property_type_id]['name'] ?? null, $landing['status']), 'url' => SeoUrl::listing($landing['city_id'], $r->property_type_id, $landing['status_id']), 'count' => $r->c])
                ->values()->all();

            $byStatus = $published()->where('city_id', $landing['city_id'])
                ->when($landing['type_id'], fn ($q) => $q->where('property_type_id', $landing['type_id']))
                ->whereNotNull('property_status_id')
                ->select('property_status_id', DB::raw('COUNT(*) as c'))->groupBy('property_status_id')->orderByDesc('c')->get();
            $groups['Buy, rent or new projects'] = $byStatus
                ->filter(fn ($r) => $r->property_status_id != $landing['status_id'])
                ->map(fn ($r) => ['name' => SeoUrl::heading($landing['city'], $landing['type'], SeoUrl::maps()['status']['id'][$r->property_status_id]['name'] ?? null), 'url' => SeoUrl::listing($landing['city_id'], $landing['type_id'], $r->property_status_id), 'count' => $r->c])
                ->values()->all();
        }

        $byCity = $published()
            ->when($landing['type_id'], fn ($q) => $q->where('property_type_id', $landing['type_id']))
            ->when($landing['status_id'], fn ($q) => $q->where('property_status_id', $landing['status_id']))
            ->whereNotNull('city_id')
            ->when($landing['city_id'], fn ($q) => $q->where('city_id', '!=', $landing['city_id']))
            ->select('city_id', DB::raw('COUNT(*) as c'))->groupBy('city_id')->orderByDesc('c')->limit(12)->get();
        $groups[$landing['city_id'] ? 'Other cities' : 'By city'] = $byCity
            ->filter(fn ($r) => isset(SeoUrl::maps()['city']['id'][$r->city_id]))
            ->map(fn ($r) => ['name' => SeoUrl::heading(SeoUrl::maps()['city']['id'][$r->city_id]['name'], $landing['type'], $landing['status']), 'url' => SeoUrl::listing($r->city_id, $landing['type_id'], $landing['status_id']), 'count' => $r->c])
            ->values()->all();

        return array_filter($groups);
    }

    public function show(string $slug)
    {
        $property = Property::where('slug', $slug)
            ->where('published', true)
            ->with(['type', 'status', 'city', 'state', 'agent.agent', 'amenities', 'floorPlans', 'seo', 'media', 'images'])
            ->first();

        if (!$property) {
            return $this->missingProperty($slug);
        }

        // Count one view per visitor session instead of every refresh
        $viewedKey = 'viewed_property_' . $property->id;
        if (!session()->has($viewedKey)) {
            $property->increment('views');
            session()->put($viewedKey, true);
        }

        $similarProperties = Property::where('published', true)
            ->where('id', '!=', $property->id)
            ->where(function ($q) use ($property) {
                $q->where('property_type_id', $property->property_type_id)
                    ->orWhere('city_id', $property->city_id);
            })
            ->with(['type', 'status', 'city', 'state', 'media', 'images'])
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('properties.show', compact('property', 'similarProperties'));
    }

    /**
     * A property URL that no longer resolves (sold, unpublished, deleted, or
     * renamed). Keep visitors and Google moving instead of hitting a dead end.
     */
    protected function missingProperty(string $slug)
    {
        // 1. Redirect added by an admin for this exact URL
        $path = '/properties/' . $slug;
        if (\Illuminate\Support\Facades\Schema::hasTable('redirects')) {
            $redirect = \App\Models\Redirect::where('is_active', true)->whereIn('from_url', [$path, $path . '/', ltrim($path, '/')])->first();
            if ($redirect) {
                $to = Str::startsWith($redirect->to_url, ['http://', 'https://']) ? $redirect->to_url : url('/' . ltrim($redirect->to_url, '/'));
                return redirect()->to($to, in_array($redirect->http_code, [301, 302, 307, 308]) ? $redirect->http_code : 301);
            }
        }

        // 2. Unpublished or deleted listing: send to the matching city/type page
        $old = Property::withTrashed()->where('slug', $slug)->first();
        if ($old && ($old->city_id || $old->property_type_id)) {
            return redirect()->to(SeoUrl::listing($old->city_id, $old->property_type_id), 301);
        }

        // 3. Unknown: 404 page with a search pre-filled from the URL words
        abort(404);
    }

    public function brochure(string $slug)
    {
        $property = Property::where('slug', $slug)
            ->where('published', true)
            ->with(['type', 'status', 'city', 'state', 'agent.agent', 'amenities', 'floorPlans'])
            ->firstOrFail();

        return view('properties.brochure', compact('property'));
    }

    public function inquiry(Request $request)
    {
        $validated = $request->validate([
            'property_id' => 'required|exists:properties,id',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100',
            'phone' => 'required|string|max:20',
            'message' => 'required|string|max:1000',
        ], [
            'phone.required' => 'Add a phone number so the agent can call you back.',
        ]);

        if (\App\Services\PhoneOtp::enabled()) {
            if (!\App\Services\PhoneOtp::isVerified($validated['phone'])) {
                return back()->withInput()->withErrors(['phone' => 'Please verify your mobile number with the OTP before sending.']);
            }
            \App\Services\PhoneOtp::forget($validated['phone']);
        }

        PropertyInquiry::create($validated);
        $property = Property::with('agent')->find($validated['property_id']);

        try {
            $notificationService = app(\App\Services\NotificationService::class);
            $siteName = $this->siteName();
            $e = fn ($v) => e($v);

            if ($property->agent && $property->agent->hasActiveSubscription()) {
                $body = "<h3>You have a new property inquiry</h3>" .
                    "<p><strong>Property:</strong> {$e($property->title)}</p>" .
                    "<p><strong>Name:</strong> {$e($validated['name'])}</p>" .
                    "<p><strong>Phone:</strong> {$e($validated['phone'])}</p>" .
                    "<p><strong>Email:</strong> {$e($validated['email'])}</p>" .
                    "<p><strong>Message:</strong> {$e($validated['message'])}</p>" .
                    "<p><a href='" . url('/agent/dashboard') . "'>Open your agent dashboard</a></p>";
                $notificationService->sendEmail($property->agent->email, "New inquiry for {$property->title} - {$siteName}", $body);
            }

            $buyerBody = "<h3>Thanks for your interest in {$e($property->title)}</h3>" .
                "<p>Hello {$e($validated['name'])},</p>" .
                "<p>We have received your inquiry. The listing agent will contact you shortly.</p>" .
                "<p>Property link: <a href='" . route('properties.show', $property->slug) . "'>{$e($property->title)}</a></p>" .
                "<br><p>Regards,<br>The {$siteName} team</p>";
            $notificationService->sendEmail($validated['email'], "Inquiry received: {$property->title} - {$siteName}", $buyerBody);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Inquiry email notification error: ' . $e->getMessage());
        }

        return back()->with('success', 'Inquiry sent. The agent will contact you shortly.');
    }

    protected function siteName(): string
    {
        return optional(\App\Models\Setting::current())->site_name ?: config('app.name', 'Homelist');
    }
}
