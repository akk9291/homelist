@extends('layouts.app')

@php
    $activeCity = $cities->firstWhere('id', (int) request('city_id'));
    $activeType = $types->firstWhere('id', (int) request('type_id')) ?? $types->firstWhere('slug', request('type'));
    $heading = collect([$activeType?->name, $activeCity ? 'in ' . $activeCity->name : null])->filter()->implode(' ');
    $heading = $heading ? 'Properties: ' . $heading : (request('keyword') ? 'Results for “' . request('keyword') . '”' : 'All properties');
    if (!empty($seo['h1'])) {
        $heading = $seo['h1'];
    }
    // On landing pages the city/type/status come from the URL, not from user filters
    $landingKeys = !empty($seo['landing']) ? ['city_id', 'type_id', 'status_id'] : [];
    $filterKeys = ['keyword', 'state_id', 'city_id', 'type_id', 'type', 'status_id', 'status', 'price_min', 'price_max', 'bedrooms', 'bathrooms', 'amenities'];
    $activeFilters = collect(request()->only(array_diff($filterKeys, $landingKeys)))->filter(fn ($v) => is_array($v) ? count($v) : $v !== null && $v !== '')->count();
    $budgets = [1000000 => '₹10 L', 2500000 => '₹25 L', 5000000 => '₹50 L', 7500000 => '₹75 L', 10000000 => '₹1 Cr', 20000000 => '₹2 Cr', 50000000 => '₹5 Cr'];
@endphp

@section('title', $seo['title'] ?? ($heading . ' - ' . ($settings->site_name ?? 'Homelist')))
@section('meta_description', $seo['description'] ?? '')
@section('canonical', $seo['canonical'] ?? '')
@section('robots', $seo['robots'] ?? '')
@if($properties->count())
    @section('og_image', $properties->first()->coverUrl('large'))
@endif

@push('head')
    @php
        $ld = [];
        if (!empty($seo['breadcrumbs'])) {
            $ld[] = ['@type' => 'BreadcrumbList', 'itemListElement' => collect($seo['breadcrumbs'])->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url']])->all()];
        }
        if (!empty($seo['landing']) && $properties->count()) {
            $ld[] = ['@type' => 'ItemList', 'name' => $heading, 'numberOfItems' => $properties->total(), 'itemListElement' => $properties->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => ($properties->firstItem() ?? 1) + $i, 'url' => route('properties.show', $p->slug), 'name' => $p->title])->all()];
        }
        if (!empty($seo['faqs'])) {
            $ld[] = ['@type' => 'FAQPage', 'mainEntity' => collect($seo['faqs'])->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all()];
        }
    @endphp
    @if($ld)
        <script type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@@graph' => $ld], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-4" x-data="{ filters: false }">
    @if(!empty($seo['breadcrumbs']))
        <nav class="text-sm text-[#667189] mb-3" aria-label="Breadcrumb">
            <ol class="flex flex-wrap gap-x-1.5">
                @foreach($seo['breadcrumbs'] as $crumb)
                    <li>
                        @if(!$loop->last)
                            <a href="{{ $crumb['url'] }}" class="hover:text-neem">{{ $crumb['name'] }}</a><span aria-hidden="true" class="ml-1.5">/</span>
                        @else
                            <span aria-current="page">{{ $crumb['name'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-mist">
        <div>
            <h1 class="font-display text-3xl sm:text-4xl font-bold text-neem">{{ $heading }}</h1>
            @if(!empty($seo['intro']))
                <p class="mt-2 text-[#3A4459] max-w-3xl leading-relaxed">{{ $seo['intro'] }}</p>
            @endif
            <p class="mt-1 text-[#667189] tabular {{ !empty($seo['intro']) ? 'sr-only' : '' }}">
                {{ number_format($properties->total()) }} {{ Str::plural('property', $properties->total()) }} found
                @if($activeFilters)
                    · <a href="{{ route('properties.index') }}" class="text-primary-600 font-semibold hover:underline">Clear filters</a>
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" class="lg:hidden btn-ghost" @click="filters = !filters" :aria-expanded="filters.toString()" aria-controls="filters">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                Filters @if($activeFilters)<span class="tabular">({{ $activeFilters }})</span>@endif
            </button>
            <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
                @foreach(request()->except(array_merge(['sort', 'page'], $landingKeys)) as $key => $value)
                    @if(is_array($value))
                        @foreach($value as $v)<input type="hidden" name="{{ $key }}[]" value="{{ $v }}">@endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="sort" class="text-sm text-[#667189] hidden sm:block">Sort</label>
                <select id="sort" name="sort" class="field !w-auto !py-2.5" onchange="this.form.submit()">
                    @foreach($sorts as $key => $label)
                        <option value="{{ $key }}" @selected($sort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn-ghost">Apply</button></noscript>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[280px_1fr] gap-8 pt-8">
        <aside id="filters" class="lg:block" :class="filters ? 'block' : 'hidden'">
            <form action="{{ route('properties.search') }}" method="GET" class="bg-white border border-mist rounded-[14px] p-5 space-y-5 lg:sticky lg:top-24">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <div>
                    <label for="f-keyword" class="field-label">Keyword</label>
                    <input id="f-keyword" type="search" name="keyword" value="{{ request('keyword') }}" placeholder="Locality, project, villa…" class="field">
                </div>

                <div>
                    <span class="field-label">Looking to</span>
                    <div class="flex flex-wrap gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="status_id" value="" class="peer sr-only" @checked(!request('status_id'))>
                            <span class="inline-block px-3 py-1.5 rounded-lg border border-mist text-sm peer-checked:bg-neem peer-checked:text-white peer-checked:border-neem peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500">Any</span>
                        </label>
                        @foreach($statuses as $status)
                            <label class="cursor-pointer">
                                <input type="radio" name="status_id" value="{{ $status->id }}" class="peer sr-only" @checked((int) request('status_id') === $status->id)>
                                <span class="inline-block px-3 py-1.5 rounded-lg border border-mist text-sm peer-checked:bg-neem peer-checked:text-white peer-checked:border-neem peer-focus-visible:ring-2 peer-focus-visible:ring-primary-500">{{ $status->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="f-type" class="field-label">Property type</label>
                    <select id="f-type" name="type_id" class="field">
                        <option value="">Any type</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}" @selected($activeType?->id === $type->id)>{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="f-state" class="field-label">State</label>
                        <select id="f-state" name="state_id" class="field">
                            <option value="">Any</option>
                            @foreach($states as $state)
                                <option value="{{ $state->id }}" @selected((int) request('state_id') === $state->id)>{{ $state->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f-city" class="field-label">City</label>
                        <select id="f-city" name="city_id" class="field">
                            <option value="">Any</option>
                            @foreach($cities as $city)
                                <option value="{{ $city->id }}" @selected((int) request('city_id') === $city->id)>{{ $city->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <span class="field-label">Budget</span>
                    <div class="grid grid-cols-2 gap-3">
                        <select name="price_min" class="field" aria-label="Minimum price">
                            <option value="">No min</option>
                            @foreach($budgets as $value => $label)
                                <option value="{{ $value }}" @selected((int) request('price_min') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="price_max" class="field" aria-label="Maximum price">
                            <option value="">No max</option>
                            @foreach($budgets as $value => $label)
                                <option value="{{ $value }}" @selected((int) request('price_max') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="f-beds" class="field-label">Bedrooms</label>
                        <select id="f-beds" name="bedrooms" class="field">
                            <option value="">Any</option>
                            @foreach([1, 2, 3, 4, 5] as $n)
                                <option value="{{ $n }}" @selected((int) request('bedrooms') === $n)>{{ $n }}+</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="f-baths" class="field-label">Bathrooms</label>
                        <select id="f-baths" name="bathrooms" class="field">
                            <option value="">Any</option>
                            @foreach([1, 2, 3, 4] as $n)
                                <option value="{{ $n }}" @selected((int) request('bathrooms') === $n)>{{ $n }}+</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if($amenities->count())
                    <fieldset>
                        <legend class="field-label">Amenities</legend>
                        <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                            @foreach($amenities as $amenity)
                                <label class="flex items-center gap-2.5 text-sm cursor-pointer">
                                    <input type="checkbox" name="amenities[]" value="{{ $amenity->id }}" @checked(in_array($amenity->id, array_map('intval', (array) request('amenities', [])), true)) class="w-4 h-4 rounded border-mist text-primary-600 focus:ring-primary-500">
                                    {{ $amenity->name }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div class="flex gap-2 pt-1">
                    <button type="submit" class="btn-primary flex-1">Show results</button>
                    @if($activeFilters)
                        <a href="{{ route('properties.index') }}" class="btn-ghost">Reset</a>
                    @endif
                </div>
            </form>
        </aside>

        <section aria-label="Results">
            @if($properties->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                    @foreach($properties as $property)
                        <div class="flex">@include('properties._card', ['property' => $property])</div>
                    @endforeach
                </div>
                <div class="mt-10">{{ $properties->links() }}</div>
            @else
                <div class="bg-white border border-mist rounded-[14px] p-10 text-center">
                    <h2 class="font-display text-2xl font-bold text-neem">No properties match these filters</h2>
                    <p class="mt-2 text-[#667189]">Try a wider budget, another city, or fewer amenities.</p>
                    <a href="{{ route('properties.index') }}" class="btn-primary mt-6">See all properties</a>
                </div>
            @endif
        </section>
    </div>

    @if(!empty($seo['links']) || !empty($seo['faqs']))
        <div class="mt-16 grid lg:grid-cols-[1fr_1fr] gap-10 border-t border-mist pt-12">
            @if(!empty($seo['links']))
                <section>
                    <h2 class="font-display text-2xl font-bold text-neem mb-5">Related searches</h2>
                    <div class="space-y-6">
                        @foreach($seo['links'] as $group => $links)
                            <div>
                                <h3 class="font-semibold text-neem mb-2 font-sans tracking-normal text-base">{{ $group }}</h3>
                                <ul class="flex flex-wrap gap-2">
                                    @foreach(array_slice($links, 0, 12) as $link)
                                        <li><a href="{{ $link['url'] }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">{{ $link['name'] }} <span class="text-[#667189] tabular">({{ number_format($link['count']) }})</span></a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
            @if(!empty($seo['faqs']))
                <section>
                    <h2 class="font-display text-2xl font-bold text-neem mb-5">Frequently asked questions</h2>
                    <div class="divide-y divide-mist border border-mist rounded-[14px] bg-white">
                        @foreach($seo['faqs'] as $faq)
                            <details class="group px-5 py-4" @if($loop->first) open @endif>
                                <summary class="font-semibold text-neem cursor-pointer list-none flex justify-between gap-4">
                                    {{ $faq['q'] }}
                                    <svg class="w-5 h-5 shrink-0 text-[#667189] group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m6 9 6 6 6-6"/></svg>
                                </summary>
                                <p class="mt-2 text-[#3A4459] leading-relaxed">{{ $faq['a'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
</div>
@endsection
