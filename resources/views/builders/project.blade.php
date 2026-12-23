@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $builder = $project->builder;
    $price = $project->priceLabel();
    $place = $project->location ?: $project->city;
    $wa = preg_replace('/[^0-9]/', '', $settings->contact_whatsapp ?: $settings->contact_phone ?: '');
    if (strlen($wa) === 10) { $wa = '91' . $wa; }
    $tel = preg_replace('/[^0-9+]/', '', $settings->contact_phone ?: $settings->contact_whatsapp ?: '');
    $gallery = $project->galleryUrls();
    $cover = $project->coverUrl() ?: ($gallery[0] ?? null);
    $facts = array_filter([
        'Type' => $project->category,
        'Status' => $project->statusLabel(),
        'Price' => $price ?: 'On request',
        'Builder' => $builder->name,
        'Configurations' => $project->configurations,
        'Location' => $place,
        'RERA number' => $project->rera_number,
    ]);
    $plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) $project->description)));
    $metaDesc = $project->name . ' by ' . $builder->name . ($place ? ' at ' . $place : '') . '. '
        . ($project->category ? $project->category . '. ' : '') . ($price ? $price . '. ' : '')
        . ($plainDesc ? Str::limit($plainDesc, 90, '') . ' ' : '') . 'Get price, brochure and site visit with ' . $siteName . '.';
@endphp

@section('title', $project->name . ' by ' . $builder->name . ($place ? ', ' . Str::afterLast($place, ', ') : '') . ' | ' . $siteName)
@section('meta_description', $metaDesc)
@section('enquiry_project', $project->id)
@section('enquiry_property_title', $project->name . ' by ' . $builder->name)
@if($cover)
    @section('og_image', $cover)
@endif

@push('head')
    <script type="application/ld+json">{!! json_encode([
        '@@context' => 'https://schema.org',
        '@@graph' => array_values(array_filter([
            array_filter([
                '@@type' => 'Place',
                'name' => $project->name,
                'url' => route('projects.show', $project->slug),
                'description' => $plainDesc ?: null,
                'image' => $cover,
                'address' => array_filter(['@@type' => 'PostalAddress', 'streetAddress' => $project->location, 'addressLocality' => $project->city, 'addressCountry' => 'IN']),
                'geo' => ($project->latitude && $project->longitude) ? ['@@type' => 'GeoCoordinates', 'latitude' => $project->latitude, 'longitude' => $project->longitude] : null,
                'containedInPlace' => null,
            ]),
            ['@@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@@type' => 'ListItem', 'position' => 1, 'name' => 'Builders & projects', 'item' => route('builders.index')],
                ['@@type' => 'ListItem', 'position' => 2, 'name' => $builder->name, 'item' => route('builders.show', $builder->slug)],
                ['@@type' => 'ListItem', 'position' => 3, 'name' => $project->name, 'item' => route('projects.show', $project->slug)],
            ]],
            $project->youtubeId() ? [
                '@@type' => 'VideoObject',
                'name' => $project->name . ' video',
                'description' => 'Video of ' . $project->name . ' by ' . $builder->name . '.',
                'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $project->youtubeId() . '/hqdefault.jpg',
                'embedUrl' => $project->youtubeEmbedUrl(),
                'uploadDate' => $project->updated_at?->toIso8601String(),
            ] : null,
        ])),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="relative bg-neem text-white overflow-hidden">
    @if($cover)
        <img src="{{ $cover }}" alt="" class="absolute inset-0 w-full h-full object-cover opacity-35" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-t from-neem via-neem/70 to-neem/30" aria-hidden="true"></div>
    @endif
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12 lg:pb-14">
        <nav class="text-sm text-[#B8C3D6]" aria-label="Breadcrumb">
            <a href="{{ route('builders.index') }}" class="hover:text-white">Builders &amp; projects</a>
            <span class="mx-1.5" aria-hidden="true">/</span>
            <a href="{{ route('builders.show', $builder->slug) }}" class="hover:text-white">{{ $builder->name }}</a>
        </nav>
        <div class="{{ $cover ? 'mt-24 sm:mt-36' : 'mt-10' }} flex flex-wrap gap-2">
            @if($project->category)<span class="text-xs font-semibold rounded-md px-2.5 py-1 bg-white text-neem">{{ $project->category }}</span>@endif
            @if($project->statusLabel())<span class="text-xs font-bold rounded-md px-2.5 py-1 bg-amber-500 text-neem">{{ $project->statusLabel() }}</span>@endif
        </div>
        <h1 class="mt-4 font-display text-4xl sm:text-6xl font-bold leading-[1.02] max-w-4xl">{{ $project->name }}</h1>
        <p class="mt-4 text-lg text-[#D9E1EE]">
            by <a href="{{ route('builders.show', $builder->slug) }}" class="font-semibold text-white underline decoration-white/40 underline-offset-4 hover:decoration-white">{{ $builder->name }}</a>
            @if($place)<span class="mx-2 text-white/40" aria-hidden="true">|</span>{{ $place }}@endif
        </p>
        @if($price)
            <p class="mt-5 font-display text-3xl font-bold text-amber-400 tabular">{{ $price }}</p>
        @endif
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 grid lg:grid-cols-12 gap-10">
    <div class="lg:col-span-8 space-y-12">
        @if($facts)
            <section>
                <h2 class="sr-only">Key details</h2>
                <dl class="grid grid-cols-2 {{ count($facts) % 3 === 0 ? 'sm:grid-cols-3' : '' }} gap-px bg-mist rounded-2xl overflow-hidden border border-mist">
                    @foreach($facts as $label => $value)
                        <div class="bg-white p-5 {{ $loop->last && count($facts) % 2 === 1 && count($facts) % 3 !== 0 ? 'col-span-2' : '' }}">
                            <dt class="text-sm text-[#667189]">{{ $label }}</dt>
                            <dd class="mt-1 font-semibold text-neem break-words">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section>
            <h2 class="font-display text-2xl font-bold text-neem mb-4">About {{ $project->name }}</h2>
            @if($plainDesc)
                <div class="max-w-[70ch] text-[#3A4459] leading-relaxed [&_p]:mb-4 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_h2]:font-display [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-neem [&_h2]:mt-6 [&_h2]:mb-2 [&_h3]:font-semibold [&_h3]:text-neem [&_h3]:mt-4 [&_a]:underline">{!! strip_tags($project->description, '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><a><blockquote>') !!}</div>
            @else
                <p class="text-[#3A4459] leading-relaxed">
                    {{ $project->name }} is a project by {{ $builder->name }}{{ $place ? ' at ' . $place : '' }}{{ $project->category ? ' (' . $project->category . ')' : '' }}.
                    For prices, available units, floor plans and a site visit, ask our team. We'll call you back, free of charge.
                </p>
            @endif
        </section>

        @if(count($gallery))
            <section>
                <h2 class="font-display text-2xl font-bold text-neem mb-4">Photos</h2>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($gallery as $i => $img)
                        <a href="{{ $img }}" target="_blank" rel="noopener" class="block aspect-[4/3] rounded-xl overflow-hidden bg-mist {{ $i === 0 ? 'col-span-2 row-span-2 sm:aspect-auto' : '' }}">
                            <img src="{{ $img }}" alt="{{ $project->name }} photo {{ $i + 1 }}" loading="lazy" class="w-full h-full object-cover hover:scale-[1.03] transition-transform duration-500">
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @if($project->youtubeEmbedUrl())
            <section>
                <h2 class="font-display text-2xl font-bold text-neem mb-4">Video</h2>
                <div class="aspect-video rounded-2xl overflow-hidden bg-neem">
                    <iframe src="{{ $project->youtubeEmbedUrl() }}" title="{{ $project->name }} video" loading="lazy" class="w-full h-full" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
                </div>
            </section>
        @endif

        <section>
            <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
                <h2 class="font-display text-2xl font-bold text-neem">Location</h2>
                <div class="flex gap-4 text-sm font-semibold">
                    <a href="{{ $project->mapUrl() }}" target="_blank" rel="noopener" class="text-neem underline underline-offset-4">Open in Google Maps</a>
                    <a href="{{ $project->directionsUrl() }}" target="_blank" rel="noopener" class="text-neem underline underline-offset-4">Get directions</a>
                </div>
            </div>
            @if($place)<p class="text-[#3A4459] mb-4">{{ $place }}</p>@endif
            <div class="aspect-[16/9] rounded-2xl overflow-hidden border border-mist bg-mist">
                <iframe src="{{ $project->mapEmbedUrl() }}" title="Map of {{ $project->name }}" loading="lazy" class="w-full h-full" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            @unless($project->latitude && $project->longitude)
                <p class="mt-2 text-xs text-[#667189]">The map shows the area found by name. Ask us for the exact site location.</p>
            @endunless
        </section>

        @if($units->count())
            <section>
                <h2 class="font-display text-2xl font-bold text-neem mb-4">Units in {{ $project->name }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    @foreach($units as $property)
                        <div class="flex">@include('properties._card', ['property' => $property])</div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <aside class="lg:col-span-4">
        <div class="lg:sticky lg:top-28 space-y-4">
            <div class="rounded-2xl bg-white border border-mist p-6">
                <h2 class="font-display text-xl font-bold text-neem">Interested in {{ $project->name }}?</h2>
                <p class="mt-2 text-sm text-[#667189]">Get prices, available units, the brochure and site-visit times. Our team calls you back, free of charge.</p>
                <div class="mt-5 space-y-2.5">
                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('open-enquiry'))" class="btn-primary w-full">Get a call back</button>
                    @if($wa)
                        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hi, I am interested in ' . $project->name . ' by ' . $builder->name . ' (Homelist): ' . route('projects.show', $project->slug)) }}" target="_blank" rel="noopener" class="notranslate btn-ghost w-full" translate="no">
                            <svg class="w-5 h-5 text-[#25D366]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 018.413 3.488 11.82 11.82 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                            Ask on WhatsApp
                        </a>
                    @endif
                    @if($tel)
                        <a href="tel:{{ $tel }}" class="btn-ghost w-full">Call {{ $settings->contact_phone ?: $tel }}</a>
                    @endif
                    @if($project->brochureUrl())
                        <a href="{{ $project->brochureUrl() }}" target="_blank" rel="noopener" class="btn-ghost w-full">Download brochure (PDF)</a>
                    @endif
                </div>
            </div>

            <a href="{{ route('builders.show', $builder->slug) }}" class="flex items-center gap-4 rounded-2xl bg-white border border-mist p-5 hover:border-primary-300 transition">
                @include('builders._logo', ['builder' => $builder, 'size' => 'w-12 h-12 text-base'])
                <span class="min-w-0">
                    <span class="block text-xs text-[#667189]">Builder</span>
                    <span class="block font-semibold text-neem truncate">{{ $builder->name }}</span>
                    <span class="block text-sm text-[#667189]">See all projects</span>
                </span>
            </a>
        </div>
    </aside>
</div>

@if($more->count())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
        <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
            <h2 class="font-display text-3xl font-bold text-neem">More from {{ $builder->name }}</h2>
            <a href="{{ route('builders.show', $builder->slug) }}" class="font-semibold text-neem underline underline-offset-4">All {{ $builder->name }} projects</a>
        </div>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($more as $p)
                @php $p->setRelation('builder', $builder); @endphp
                <div class="flex">@include('builders._project-card', ['project' => $p, 'showBuilder' => false])</div>
            @endforeach
        </div>
    </section>
@endif
@endsection
