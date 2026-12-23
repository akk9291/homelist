@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $hasFilters = collect($filters)->filter(fn ($v) => $v !== '')->isNotEmpty();
    $cityList = collect($cities)->keys();
    $statusLabel = $filters['status'] ? \App\Models\BuilderProject::STATUSES[$filters['status']] : null;
    $titleBits = array_filter([
        $selectedBuilder ? 'by ' . $selectedBuilder->name : null,
        $filters['city'] ? 'in ' . $filters['city'] : null,
    ]);
    $lead = $filters['type'] ? \App\Models\BuilderProject::TYPE_GROUPS[$filters['type']]['title'] : 'Projects';
    if ($statusLabel) {
        $lead = $statusLabel . ' ' . Str::lcfirst($lead);
    }
    $pageTitle = ($titleBits || $filters['type'] || $statusLabel) ? trim($lead . ' ' . implode(' ', $titleBits)) : ($filters['q'] !== '' ? 'Projects matching "' . $filters['q'] . '"' : 'Builders & projects in Indore, Jaipur and beyond');
@endphp

@section('title', $pageTitle . ' | ' . $siteName)
@section('meta_description', 'See ' . number_format($totals['projects']) . ' projects by ' . $totals['builders'] . ' builders in ' . ($cityList->take(4)->implode(', ') ?: 'Indore and Jaipur') . ': plots, flats, villas, townships and commercial space. Enquire free with ' . $siteName . '.')
@if($hasFilters)
    @section('canonical', route('builders.index'))
@endif

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@@type' => 'ItemList',
        'name' => 'Builders on ' . $siteName,
        'itemListElement' => $builders->values()->map(fn ($b, $i) => [
            '@@type' => 'ListItem', 'position' => $i + 1, 'name' => $b->name, 'url' => route('builders.show', $b->slug),
        ])->all(),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="bg-neem text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20 grid lg:grid-cols-12 gap-10 items-end">
        <div class="lg:col-span-7">
            <h1 class="font-display text-[40px] leading-[1.05] sm:text-6xl font-bold">Builders &amp; projects</h1>
            <p class="mt-5 text-lg text-[#D9E1EE] max-w-2xl leading-relaxed">Every project from the builders we work with, in one place: plots, flats, villas, townships and commercial space. Ask about any of them and our team will call you, free of charge.</p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a href="#projects" class="inline-flex items-center gap-2 rounded-xl bg-amber-500 text-neem font-semibold px-5 py-3 hover:bg-amber-400">Browse projects</a>
                <a href="{{ route('builders.register') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 text-white font-semibold px-5 py-3 hover:bg-white/20">Are you a builder? List your projects</a>
            </div>
        </div>
        <dl class="lg:col-span-5 grid grid-cols-3 gap-6 lg:pl-10 lg:border-l border-white/15">
            <div>
                <dt class="text-sm text-[#B8C3D6]">Builders</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($totals['builders']) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B8C3D6]">Projects</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($totals['projects']) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B8C3D6]">Cities</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($totals['cities']) }}</dd>
            </div>
        </dl>
    </div>
</section>

{{-- Builders --}}
@unless($hasFilters)
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-6">
            <div>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">Builders</h2>
                <p class="mt-2 text-[#667189]">Open a builder to see all their projects.</p>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($builders as $b)
                <a href="{{ route('builders.show', $b->slug) }}" class="group flex gap-4 rounded-[14px] bg-white border border-mist p-5 hover:border-primary-300 hover:shadow-[0_8px_24px_-12px_rgba(19,33,60,.25)] transition">
                    @include('builders._logo', ['builder' => $b, 'size' => 'w-14 h-14 text-lg'])
                    <span class="min-w-0">
                        <span class="block font-display text-lg font-bold text-neem leading-snug group-hover:underline">{{ $b->name }}</span>
                        <span class="block text-sm text-[#667189] mt-0.5">
                            {{ $b->live_projects_count }} {{ Str::plural('project', $b->live_projects_count) }}@if($b->city) · {{ $b->city }}@endif @if($b->since_year) · since {{ $b->since_year }}@endif
                        </span>
                        @if($b->about)
                            <span class="text-sm text-[#3A4459] mt-2 line-clamp-2">{{ $b->about }}</span>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>
    </section>
@endunless

{{-- Projects --}}
<section id="projects" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 scroll-mt-24">
    <div class="mb-6">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">{{ $hasFilters ? $pageTitle : 'All projects' }}</h2>
        <p class="mt-2 text-[#667189]">
            {{ number_format($projects->total()) }} {{ Str::plural('project', $projects->total()) }}
            @if($hasFilters) · <a href="{{ route('builders.index') }}#projects" class="font-medium text-neem underline">Clear filters</a>@endif
        </p>
    </div>

    <form method="GET" action="{{ route('builders.index') }}#projects" class="rounded-2xl bg-white border border-mist p-4 grid grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="col-span-2 lg:col-span-3">
            <label for="f-q" class="field-label">Search</label>
            <input id="f-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Project, builder or area" class="field">
        </div>
        <div class="lg:col-span-2">
            <label for="f-city" class="field-label">City</label>
            <select id="f-city" name="city" class="field">
                <option value="">All cities</option>
                @foreach($cities as $city => $n)
                    <option value="{{ $city }}" @selected($filters['city'] === $city)>{{ $city }} ({{ $n }})</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="f-builder" class="field-label">Builder</label>
            <select id="f-builder" name="builder" class="field">
                <option value="">All builders</option>
                @foreach($builders as $b)
                    <option value="{{ $b->slug }}" @selected($filters['builder'] === $b->slug)>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="f-type" class="field-label">Type</label>
            <select id="f-type" name="type" class="field">
                <option value="">All types</option>
                @foreach(\App\Models\BuilderProject::TYPE_GROUPS as $key => $g)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $g['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-2">
            <label for="f-status" class="field-label">Status</label>
            <select id="f-status" name="status" class="field">
                <option value="">Any status</option>
                @foreach(\App\Models\BuilderProject::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-1">
            <button type="submit" class="btn-primary w-full !px-3">Show</button>
        </div>
    </form>

    @if($projects->count())
        <div class="mt-6 grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($projects as $project)
                <div class="flex">@include('builders._project-card', ['project' => $project])</div>
            @endforeach
        </div>
        <div class="mt-10">{{ $projects->fragment('projects')->links() }}</div>
    @else
        <div class="mt-6 rounded-2xl border border-dashed border-mist bg-white p-10 text-center">
            <p class="font-display text-xl font-bold text-neem">No projects match these filters</p>
            <p class="mt-2 text-[#667189]">Try another city or type, or tell us what you need and we'll find it for you.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-3">
                <a href="{{ route('builders.index') }}#projects" class="btn-ghost">Clear filters</a>
                <a href="{{ route('leads.requirement') }}" class="btn-primary">Post your requirement</a>
            </div>
        </div>
    @endif
</section>

{{-- For builders --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
    <div class="rounded-3xl bg-paper border border-mist p-8 lg:p-12 grid lg:grid-cols-12 gap-8 items-center">
        <div class="lg:col-span-8">
            <h2 class="font-display text-3xl font-bold text-neem">Are you a builder or developer?</h2>
            <p class="mt-3 text-[#3A4459] leading-relaxed max-w-2xl">Get your own page on {{ $siteName }} with all your projects, and receive verified enquiries from buyers. Send us your company details; our team checks them and puts your page live, usually within one working day.</p>
        </div>
        <div class="lg:col-span-4 lg:text-right">
            <a href="{{ route('builders.register') }}" class="btn-primary">Register your company</a>
        </div>
    </div>
</section>
@endsection
