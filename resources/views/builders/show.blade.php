@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $count = $projects->count();
    $cityNames = $cities->keys();
    $desc = $builder->name . ': ' . $count . ' ' . Str::plural('project', $count) . ($cityNames->count() ? ' in ' . $cityNames->take(3)->implode(', ') : '') . '. '
        . Str::limit((string) $builder->about, 110, '') . ' Enquire free on ' . $siteName . '.';
    $wa = preg_replace('/[^0-9]/', '', $settings->contact_whatsapp ?: $settings->contact_phone ?: '');
    if (strlen($wa) === 10) { $wa = '91' . $wa; }
@endphp

@section('title', $builder->name . ' projects' . ($cityNames->count() ? ' in ' . $cityNames->take(2)->implode(' & ') : '') . ' | ' . $siteName)
@section('meta_description', $desc)
@section('enquiry_property_title', $builder->name . ' projects')
@if($builder->logoUrl())
    @section('og_image', $builder->logoUrl())
@endif

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@@graph' => array_values(array_filter([
            array_filter([
                '@@type' => 'Organization',
                'name' => $builder->name,
                'url' => route('builders.show', $builder->slug),
                'logo' => $builder->logoUrl(),
                'description' => $builder->about,
                'foundingDate' => $builder->since_year ? (string) $builder->since_year : null,
                'address' => $builder->city ? ['@@type' => 'PostalAddress', 'addressLocality' => $builder->city, 'addressCountry' => 'IN'] : null,
            ]),
            ['@@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@@type' => 'ListItem', 'position' => 2, 'name' => 'Builders & projects', 'item' => route('builders.index')],
                ['@@type' => 'ListItem', 'position' => 3, 'name' => $builder->name, 'item' => route('builders.show', $builder->slug)],
            ]],
        ])),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="bg-neem text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-14 lg:pb-16">
        <nav class="text-sm text-[#B8C3D6]" aria-label="Breadcrumb">
            <a href="{{ route('builders.index') }}" class="hover:text-white">Builders &amp; projects</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <span class="text-white">{{ $builder->name }}</span>
        </nav>
        <div class="mt-8 grid lg:grid-cols-12 gap-10 items-end">
            <div class="lg:col-span-8 flex flex-col sm:flex-row gap-6 sm:items-center">
                @include('builders._logo', ['builder' => $builder, 'size' => 'w-24 h-24 text-3xl', 'dark' => true])
                <div>
                    <h1 class="font-display text-4xl sm:text-5xl font-bold leading-[1.05]">{{ $builder->name }}</h1>
                    @if($builder->about)
                        <p class="mt-4 text-lg text-[#D9E1EE] max-w-2xl leading-relaxed">{{ $builder->about }}</p>
                    @endif
                </div>
            </div>
            <div class="lg:col-span-4 flex flex-wrap lg:justify-end gap-3">
                <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-enquiry'))" class="inline-flex items-center gap-2 rounded-xl bg-amber-500 text-neem font-semibold px-5 py-3 hover:bg-amber-400">Get a call back</button>
                @if($wa)
                    <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hi, I want details of ' . $builder->name . ' projects (Homelist): ' . route('builders.show', $builder->slug)) }}" target="_blank" rel="noopener" class="notranslate inline-flex items-center gap-2 rounded-xl bg-white/10 text-white font-semibold px-5 py-3 hover:bg-white/20" translate="no">WhatsApp</a>
                @endif
            </div>
        </div>
        <dl class="mt-10 pt-8 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-6">
            <div>
                <dt class="text-sm text-[#B8C3D6]">Projects</dt>
                <dd class="font-display text-3xl font-bold tabular">{{ $count }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B8C3D6]">{{ Str::plural('City', $cityNames->count()) }}</dt>
                <dd class="font-display text-xl font-bold mt-1.5">{{ $cityNames->take(3)->implode(', ') ?: ($builder->city ?: '–') }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B8C3D6]">In business since</dt>
                <dd class="font-display text-3xl font-bold tabular">{{ $builder->since_year ?: '–' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B8C3D6]">RERA</dt>
                <dd class="font-display text-lg font-bold mt-1.5 break-words">{{ $builder->rera_number ?: 'Ask us' }}</dd>
            </div>
        </dl>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14" x-data="{ type: '' }">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">{{ $builder->name }} projects</h2>
        @if($categories->count() > 1)
            <div class="flex flex-wrap gap-2 text-sm font-semibold" role="group" aria-label="Filter by type">
                <button type="button" @click="type = ''" :class="type === '' ? 'bg-neem text-white' : 'bg-white text-neem border border-mist hover:bg-paper'" class="px-3.5 py-1.5 rounded-full">All ({{ $count }})</button>
                @foreach($categories as $cat => $n)
                    <button type="button" @click="type = @js($cat)" :class="type === @js($cat) ? 'bg-neem text-white' : 'bg-white text-neem border border-mist hover:bg-paper'" class="px-3.5 py-1.5 rounded-full">{{ $cat }} ({{ $n }})</button>
                @endforeach
            </div>
        @endif
    </div>

    @if($count)
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($projects as $project)
                @php $project->setRelation('builder', $builder); @endphp
                <div class="flex" x-show="type === '' || type === @js($project->tag())">@include('builders._project-card', ['project' => $project, 'showBuilder' => false])</div>
            @endforeach
        </div>
    @else
        <p class="rounded-2xl border border-dashed border-mist bg-white p-8 text-center text-[#667189]">Projects are being added. Ask us for the latest from {{ $builder->name }}.</p>
    @endif
</section>

@if($units->count())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
        <h2 class="font-display text-3xl font-bold text-neem mb-6">Units for sale and rent</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($units as $property)
                <div class="flex">@include('properties._card', ['property' => $property])</div>
            @endforeach
        </div>
    </section>
@endif

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
    <div class="rounded-3xl bg-paper border border-mist p-8 lg:p-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <h2 class="font-display text-2xl font-bold text-neem">Looking at {{ $builder->name }} projects?</h2>
            <p class="mt-2 text-[#3A4459]">Tell us your budget and preferred area. We'll share prices, floor plans and site-visit times.</p>
        </div>
        <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-enquiry'))" class="btn-primary shrink-0">Get a call back</button>
    </div>
</section>
@endsection
