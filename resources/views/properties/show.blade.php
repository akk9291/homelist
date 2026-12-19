@extends('layouts.app')

@php $isRent = $property->status && Str::contains(Str::lower($property->status->name), ['rent', 'lease']); @endphp
@php
    $gallery = $property->galleryUrls();
    // Many imported addresses already include the city and state; only append what's missing
    $location = trim((string) $property->address);
    foreach ([$property->city?->name, $property->state?->name] as $part) {
        if ($part && stripos($location, $part) === false) {
            $location = trim($location . ', ' . $part, ', ');
        }
    }
    $perSqft = ($property->area > 0 && $property->price > 0) ? \App\Models\Property::indianNumber($property->price / $property->area) : null;
    $isSaved = auth()->check() && auth()->user()->favoriteProperties->contains($property->id);
    $inCompare = in_array($property->id, array_map('intval', session('compare_list', [])), true);
    $agentUser = $property->agent;
    $agentProfile = $agentUser?->agent;
    $rawPhone = $agentProfile?->phone ?: ($settings->contact_whatsapp ?: $settings->contact_phone);
    $cleanPhone = preg_replace('/[^0-9]/', '', (string) $rawPhone);
    $waText = 'Hello, I am interested in "' . $property->title . '" (' . $property->price_label . ') on ' . ($settings->site_name ?? 'Homelist') . ': ' . url()->current();
    $specs = array_filter([
        'Property type' => $property->type?->name,
        'Listed for' => $property->status?->name,
        'Bedrooms' => $property->bedrooms,
        'Bathrooms' => $property->bathrooms,
        'Built-up area' => $property->area ? number_format($property->area) . ' sq ft' : null,
        'Price per sq ft' => $perSqft ? '₹' . $perSqft : null,
        'Facing' => $property->facing,
        'Furnishing' => $property->furnishing,
        'Ownership' => $property->ownership,
        'Listed on' => $property->published_at?->format('j M Y'),
    ], fn ($v) => $v !== null && $v !== '' && $v !== 0);
@endphp

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $cityName = $property->city?->name;
    $typeName = $property->type?->name;
    $statusPhrase = $property->status ? \App\Support\SeoUrl::statusPhrase($property->status->name) : null;
    // Auto title: "{listing title} - ₹85 L"; admin SEO tab overrides it
    $autoTitle = Str::limit($property->title, 70, '') . ($property->price > 0 ? ' - ' . $property->price_label : '');
    $seoTitle = $property->seo?->meta_title ?: $autoTitle;
    // Auto description from the facts buyers search for
    $facts = collect([
        $property->bedrooms ? $property->bedrooms . ' BHK' : null,
        $typeName ? Str::lower($typeName) . ' property' : 'property',
        $statusPhrase,
        $location ? 'in ' . $location : null,
    ])->filter()->implode(' ');
    $extras = collect([
        $property->price > 0 ? 'Price ' . $property->price_label . ($perSqft ? ' (₹' . $perSqft . '/sq ft)' : '') : null,
        $property->area ? number_format($property->area) . ' sq ft' : null,
        $property->furnishing,
        $property->facing ? $property->facing . ' facing' : null,
        $property->amenities->count() ? $property->amenities->count() . ' amenities' : null,
    ])->filter()->implode(', ');
    $autoDescription = Str::limit(Str::ucfirst($facts) . '. ' . ($extras ? $extras . '. ' : '') . 'Photos, details and direct agent contact on ' . $siteName . '.', 158);
    $seoDescription = $property->seo?->meta_description ?: $autoDescription;
    $seoKeywords = $property->seo?->keywords ?: collect([$property->bedrooms ? $property->bedrooms . ' bhk' : null, $typeName ? Str::lower($typeName) . ' property' : null, $cityName ? 'property in ' . Str::lower($cityName) : null, $statusPhrase && $cityName ? 'property ' . $statusPhrase . ' in ' . Str::lower($cityName) : null])->filter()->implode(', ');
    // Breadcrumbs point at the SEO landing pages
    $crumbs = [['name' => 'Home', 'url' => route('home')]];
    if ($property->city_id) {
        $crumbs[] = ['name' => 'Property in ' . $cityName, 'url' => \App\Support\SeoUrl::listing($property->city_id)];
        if ($property->property_type_id) {
            $crumbs[] = ['name' => \App\Support\SeoUrl::heading($cityName, $typeName, null), 'url' => \App\Support\SeoUrl::listing($property->city_id, $property->property_type_id)];
        }
    } else {
        $crumbs[] = ['name' => 'Properties', 'url' => route('properties.index')];
    }
    $crumbs[] = ['name' => Str::limit($property->title, 60), 'url' => route('properties.show', $property->slug)];
@endphp

@section('title', $seoTitle . ' | ' . $siteName)
@section('meta_description', $seoDescription)
@section('canonical', route('properties.show', $property->slug))
@section('og_type', 'article')
@section('og_image', $property->coverUrl('large'))

@push('head')
    <meta name="keywords" content="{{ $seoKeywords }}">
    @if($property->published_at)<meta property="article:published_time" content="{{ $property->published_at->toAtomString() }}">@endif
    <meta property="article:modified_time" content="{{ optional($property->updated_at)->toAtomString() }}">
@endpush

@section('enquiry_property', $property->id)
@section('enquiry_property_title', $property->title)

@section('content')
@php
    $residential = $property->bedrooms || in_array(Str::lower((string) $typeName), ['residential', 'farm house', 'hostel building']);
    $place = array_filter([
        '@type' => $residential ? 'Residence' : 'Place',
        'name' => $property->title,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $property->address,
            'addressLocality' => $cityName,
            'addressRegion' => $property->state?->name,
            'addressCountry' => 'IN',
        ]),
        'geo' => ($property->latitude && $property->longitude) ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $property->latitude, 'longitude' => (float) $property->longitude] : null,
        'floorSize' => $property->area ? ['@type' => 'QuantitativeValue', 'value' => (int) $property->area, 'unitCode' => 'FTK'] : null,
        'numberOfRooms' => $property->bedrooms ?: null,
        'numberOfBathroomsTotal' => $property->bathrooms ?: null,
        'amenityFeature' => $property->amenities->count() ? $property->amenities->map(fn ($a) => ['@type' => 'LocationFeatureSpecification', 'name' => $a->name, 'value' => true])->values()->all() : null,
    ]);
    $listingLd = array_filter([
        '@type' => 'RealEstateListing',
        'name' => $property->title,
        'description' => $seoDescription,
        'url' => route('properties.show', $property->slug),
        'image' => array_values(array_filter($gallery, fn ($u) => !str_contains($u, 'images.unsplash.com'))) ?: null,
        'datePosted' => optional($property->published_at)->toDateString(),
        'dateModified' => optional($property->updated_at)->toAtomString(),
        'offers' => $property->price > 0 ? array_filter([
            '@type' => 'Offer',
            'price' => (float) $property->price,
            'priceCurrency' => 'INR',
            'availability' => 'https://schema.org/InStock',
            'businessFunction' => Str::contains(Str::lower((string) $property->status?->name), ['rent', 'p.g', 'pg']) ? 'https://purl.org/goodrelations/v1#LeaseOut' : 'https://purl.org/goodrelations/v1#Sell',
            'seller' => $agentUser ? ['@type' => 'RealEstateAgent', 'name' => $agentUser->name, 'url' => route('agents.show', $agentUser->id)] : null,
        ]) : null,
        'about' => $place,
    ]);
    $youtubeId = $property->youtubeId();
    $videoLd = $youtubeId ? [
        '@type' => 'VideoObject',
        'name' => 'Video tour: ' . $property->title,
        'description' => $seoDescription,
        'thumbnailUrl' => [$property->youtubeThumbnail()],
        'uploadDate' => optional($property->updated_at ?? $property->created_at)->toAtomString(),
        'embedUrl' => 'https://www.youtube-nocookie.com/embed/' . $youtubeId,
        'contentUrl' => 'https://www.youtube.com/watch?v=' . $youtubeId,
    ] : null;
    $breadcrumbLd = ['@type' => 'BreadcrumbList', 'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url']])->all()];
@endphp
<script type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@@graph' => array_values(array_filter([$listingLd, $breadcrumbLd, $videoLd]))], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-20 lg:pb-0"
     x-data="{ viewer: false, idx: 0, photos: @js($gallery),
               open(i) { this.idx = i; this.viewer = true; document.body.style.overflow = 'hidden'; },
               close() { this.viewer = false; document.body.style.overflow = ''; },
               next() { this.idx = (this.idx + 1) % this.photos.length; },
               prev() { this.idx = (this.idx - 1 + this.photos.length) % this.photos.length; } }"
     @keydown.escape.window="close()" @keydown.arrow-right.window="viewer && next()" @keydown.arrow-left.window="viewer && prev()">

    <nav class="text-sm text-[#667189] mb-5" aria-label="Breadcrumb">
        <ol class="flex flex-wrap gap-x-1.5">
            @foreach($crumbs as $crumb)
                @continue($loop->last)
                <li><a href="{{ $crumb['url'] }}" class="hover:text-neem">{{ $crumb['name'] }}</a>@unless($loop->remaining === 1)<span aria-hidden="true" class="ml-1.5">/</span>@endunless</li>
            @endforeach
        </ol>
    </nav>

    {{-- Photos --}}
    @php $photoCount = count($gallery); @endphp
    @if($photoCount >= 3)
        <div class="grid grid-cols-4 grid-rows-2 gap-2 h-[280px] sm:h-[420px] lg:h-[520px] rounded-2xl overflow-hidden">
            <button type="button" @click="open(0)" class="col-span-4 sm:col-span-3 row-span-2 relative bg-mist group" aria-label="Open photo viewer">
                <img src="{{ $gallery[0] }}" alt="{{ $property->title }}" fetchpriority="high" class="w-full h-full object-cover group-hover:opacity-95">
            </button>
            @foreach(array_slice($gallery, 1, 2) as $i => $url)
                <button type="button" @click="open({{ $i + 1 }})" class="hidden sm:block relative bg-mist group" aria-label="Open photo {{ $i + 2 }}">
                    <img src="{{ $url }}" alt="{{ $property->title }} - photo {{ $i + 2 }}" loading="lazy" class="w-full h-full object-cover group-hover:opacity-95">
                    @if($i === 1 && $photoCount > 3)
                        <span class="absolute inset-0 bg-neem/60 text-white font-semibold flex items-center justify-center">+{{ $photoCount - 3 }} photos</span>
                    @endif
                </button>
            @endforeach
        </div>
    @elseif($photoCount === 2)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 h-[280px] sm:h-[460px] rounded-2xl overflow-hidden">
            @foreach($gallery as $i => $url)
                <button type="button" @click="open({{ $i }})" class="relative bg-mist group {{ $i ? 'hidden sm:block' : '' }}" aria-label="Open photo {{ $i + 1 }}">
                    <img src="{{ $url }}" alt="{{ $property->title }}{{ $i ? ' - photo ' . ($i + 1) : '' }}" fetchpriority="{{ $i ? 'auto' : 'high' }}" class="w-full h-full object-cover group-hover:opacity-95">
                </button>
            @endforeach
        </div>
    @else
        {{-- One photo: show it whole on a blurred copy of itself, so portrait images and posters aren't cropped --}}
        <button type="button" @click="open(0)" class="relative block w-full h-[280px] sm:h-[460px] rounded-2xl overflow-hidden bg-neem group" aria-label="Open photo">
            <img src="{{ $gallery[0] }}" alt="" aria-hidden="true" class="absolute inset-0 w-full h-full object-cover scale-110 blur-2xl opacity-60">
            <img src="{{ $gallery[0] }}" alt="{{ $property->title }}" fetchpriority="high" class="relative mx-auto h-full w-auto max-w-full object-contain">
        </button>
    @endif
    @if(count($gallery) > 1 || $youtubeId)
        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
            @if(count($gallery) > 1)
                <button type="button" @click="open(0)" class="text-sm font-semibold text-primary-600 hover:underline">View all {{ count($gallery) }} photos</button>
            @endif
            @if($youtubeId)
                <a href="#video" class="inline-flex items-center gap-1.5 rounded-full bg-[#FF0000] hover:bg-[#d90000] text-white text-sm font-semibold pl-2.5 pr-3.5 py-1.5">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14z"/></svg>
                    Watch video tour
                </a>
            @endif
        </div>
    @endif

    {{-- Photo viewer --}}
    <div x-show="viewer" x-cloak x-transition.opacity class="fixed inset-0 z-[70] bg-neem-900/95 flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Photos">
        <button type="button" @click="close()" class="absolute top-4 right-4 text-white p-2" aria-label="Close">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
        <template x-if="photos.length > 1">
            <button type="button" @click="prev()" class="absolute left-2 sm:left-6 text-white p-3 bg-white/10 hover:bg-white/20 rounded-full" aria-label="Previous photo">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m15 5-7 7 7 7"/></svg>
            </button>
        </template>
        <img :src="photos[idx]" :alt="@js($property->title) + ' - photo ' + (idx + 1)" class="max-h-[85vh] max-w-full rounded-lg object-contain">
        <template x-if="photos.length > 1">
            <button type="button" @click="next()" class="absolute right-2 sm:right-6 text-white p-3 bg-white/10 hover:bg-white/20 rounded-full" aria-label="Next photo">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m9 5 7 7-7 7"/></svg>
            </button>
        </template>
        <p class="absolute bottom-4 inset-x-0 text-center text-white/80 text-sm tabular" x-text="(idx + 1) + ' / ' + photos.length"></p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-[1fr_380px] gap-10 lg:gap-14 mt-8">
        <div class="min-w-0">
            {{-- Title block --}}
            <div class="pb-8 border-b border-mist">
                <div class="flex flex-wrap gap-2 mb-3">
                    @if($property->status)<span class="bg-primary-50 text-primary-700 text-sm font-semibold px-2.5 py-1 rounded-md">{{ $property->status->name }}</span>@endif
                    @if($property->featured)<span class="bg-amber-500 text-neem text-sm font-bold px-2.5 py-1 rounded-md">Featured</span>@endif
                </div>
                <h1 class="font-display text-3xl sm:text-[42px] leading-tight font-bold text-neem">{{ $property->title }}</h1>
                @if($location)
                    <p class="mt-2 text-[#667189] flex items-start gap-1.5">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/></svg>
                        {{ $location }}
                    </p>
                @endif

                <div class="mt-6 flex flex-wrap items-end gap-x-8 gap-y-4">
                    <div>
                        <p class="font-display text-4xl font-bold text-neem tabular leading-none">{{ $property->price_label }}</p>
                        @if($property->price > 0)<p class="mt-1.5 text-sm text-[#667189] tabular">{{ $property->price_full }}@if($perSqft) · ₹{{ $perSqft }} per sq ft @endif</p>@endif
                        @php
                            $emiEstimate = null;
                            if (!$isRent && $property->price >= 500000) {
                                $loanAmt = $property->price * 0.8; $mr = 8.5 / 1200; $nm = 240; $ff = pow(1 + $mr, $nm);
                                $emiEstimate = (int) round($loanAmt * $mr * $ff / ($ff - 1));
                            }
                        @endphp
                        @if($emiEstimate)
                            <a href="#emi" class="mt-2 inline-flex items-center gap-1.5 text-sm text-primary-600 font-semibold hover:underline">
                                EMI about <span class="tabular">₹{{ \App\Models\Property::indianNumber($emiEstimate) }}</span>/month · Calculate
                            </a>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-x-6 gap-y-2 text-neem">
                        @if($property->bedrooms)<p><span class="font-display text-2xl font-bold tabular">{{ $property->bedrooms }}</span> bed</p>@endif
                        @if($property->bathrooms)<p><span class="font-display text-2xl font-bold tabular">{{ $property->bathrooms }}</span> bath</p>@endif
                        @if($property->area)<p><span class="font-display text-2xl font-bold tabular">{{ number_format($property->area) }}</span> sq ft</p>@endif
                    </div>
                </div>

                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('wishlist.toggle', $property->id) }}" class="btn-ghost {{ $isSaved ? '!text-red-600 !border-red-200' : '' }}">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="{{ $isSaved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2"><path stroke-linejoin="round" d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg>
                        {{ $isSaved ? 'Saved' : 'Save' }}
                    </a>
                    @if($inCompare)
                        <a href="{{ route('compare') }}" class="btn-ghost">In compare list</a>
                    @else
                        <a href="{{ route('compare.add', $property->id) }}" class="btn-ghost">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h8M13 16h8"/></svg>
                            Compare
                        </a>
                    @endif
                    <a href="{{ route('properties.brochure', $property->slug) }}" target="_blank" rel="noopener" class="btn-ghost">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0-4-4m4 4 4-4M5 19h14"/></svg>
                        Brochure
                    </a>
                    <button type="button" class="btn-ghost" x-data="{ copied: false }"
                            @click="navigator.share ? navigator.share({ title: @js($property->title), url: location.href }).catch(() => {}) : navigator.clipboard.writeText(location.href).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4M18 5a2 2 0 1 1 0 .01M6 12a2 2 0 1 1 0 .01M18 19a2 2 0 1 1 0 .01"/></svg>
                        <span x-text="copied ? 'Link copied' : 'Share'">Share</span>
                    </button>
                </div>
            </div>

            {{-- Description --}}
            <section class="py-8 border-b border-mist">
                <h2 class="font-display text-2xl font-bold text-neem mb-4">About this property</h2>
                <div class="prose max-w-[70ch] text-[#3A4459] leading-relaxed [&_p]:mb-4 [&_ul]:list-disc [&_ul]:pl-5">
                    {!! $property->description ?: '<p>The agent hasn\'t added a description yet. Send an inquiry to ask for details.</p>' !!}
                </div>
            </section>

            {{-- Video tour (YouTube). Loads the player only when the visitor presses play. --}}
            @if($youtubeId)
                <section class="py-8 border-b border-mist scroll-mt-24" id="video">
                    <h2 class="font-display text-2xl font-bold text-neem mb-4">Video tour</h2>
                    <div class="relative aspect-video rounded-2xl overflow-hidden bg-neem" x-data="{ play: false }">
                        <template x-if="play">
                            <iframe src="{{ $property->youtubeEmbedUrl(true) }}" title="Video tour: {{ $property->title }}" class="absolute inset-0 w-full h-full" frameborder="0"
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                        </template>
                        <button type="button" x-show="!play" @click="play = true" class="group absolute inset-0 w-full h-full" aria-label="Play video tour of {{ $property->title }}">
                            <img src="{{ $property->youtubeThumbnail() }}" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-300">
                            <span class="absolute inset-0 bg-gradient-to-t from-neem/70 via-neem/10 to-transparent"></span>
                            <span class="absolute inset-0 flex items-center justify-center">
                                <span class="w-[72px] h-[50px] rounded-2xl bg-[#FF0000] group-hover:bg-[#d90000] flex items-center justify-center shadow-xl transition-colors">
                                    <svg class="w-7 h-7 text-white translate-x-0.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14z"/></svg>
                                </span>
                            </span>
                            <span class="absolute left-4 bottom-4 text-left text-white font-semibold text-sm sm:text-base drop-shadow">Watch the walkthrough</span>
                        </button>
                    </div>
                    <a href="https://www.youtube.com/watch?v={{ $youtubeId }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm font-semibold text-primary-600 hover:underline">Open on YouTube</a>
                </section>
            @endif

            {{-- Specs --}}
            <section class="py-8 border-b border-mist">
                <h2 class="font-display text-2xl font-bold text-neem mb-4">Details</h2>
                <dl class="grid sm:grid-cols-2 gap-x-10">
                    @foreach($specs as $label => $value)
                        <div class="flex justify-between gap-4 py-3 border-b border-mist/70">
                            <dt class="text-[#667189]">{{ $label }}</dt>
                            <dd class="font-semibold text-neem text-right tabular">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            {{-- Amenities --}}
            @if($property->amenities->count())
                <section class="py-8 border-b border-mist">
                    <h2 class="font-display text-2xl font-bold text-neem mb-4">Amenities</h2>
                    <ul class="grid grid-cols-2 sm:grid-cols-3 gap-y-3 gap-x-6">
                        @foreach($property->amenities as $amenity)
                            <li class="flex items-center gap-2.5 text-neem">
                                <svg class="w-5 h-5 text-primary-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                                {{ $amenity->name }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Floor plans --}}
            @if($property->floorPlans->count())
                <section class="py-8 border-b border-mist">
                    <h2 class="font-display text-2xl font-bold text-neem mb-4">Floor plans</h2>
                    <div class="divide-y divide-mist border border-mist rounded-[14px] bg-white">
                        @foreach($property->floorPlans as $plan)
                            <div x-data="{ open: {{ $loop->first ? 'true' : 'false' }} }">
                                <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="w-full flex flex-wrap items-center justify-between gap-3 px-5 py-4 text-left">
                                    <span>
                                        <span class="block font-semibold text-neem">{{ $plan->name }}</span>
                                        <span class="text-sm text-[#667189] tabular">
                                            {{ collect([$plan->size ? number_format($plan->size) . ' sq ft' : null, $plan->bedrooms ? $plan->bedrooms . ' bed' : null, $plan->bathrooms ? $plan->bathrooms . ' bath' : null])->filter()->implode(' / ') }}
                                        </span>
                                    </span>
                                    <span class="flex items-center gap-4">
                                        @if($plan->price)<span class="font-display font-bold text-neem tabular">{{ \App\Models\Property::shortInr((float) $plan->price) }}</span>@endif
                                        <svg class="w-5 h-5 text-[#667189] transition-transform" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="m6 9 6 6 6-6"/></svg>
                                    </span>
                                </button>
                                <div x-show="open" x-cloak class="px-5 pb-5 text-[#3A4459]">
                                    @if($plan->description)<p class="mb-4">{{ $plan->description }}</p>@endif
                                    @if($plan->image)
                                        <img src="{{ asset('storage/' . $plan->image) }}" alt="{{ $plan->name }} floor plan" loading="lazy" class="max-w-xl w-full rounded-lg border border-mist">
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($property->latitude && $property->longitude)
                <section class="py-8 border-b border-mist">
                    <h2 class="font-display text-2xl font-bold text-neem mb-4">Location</h2>
                    <div class="aspect-[16/9] rounded-[14px] overflow-hidden border border-mist bg-mist">
                        <iframe title="Map of {{ $property->title }}" class="w-full h-full" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                                src="https://maps.google.com/maps?q={{ $property->latitude }},{{ $property->longitude }}&z=15&output=embed"></iframe>
                    </div>
                </section>
            @endif

            @if(!$isRent && $property->price >= 100000)
                <section class="py-8 border-b border-mist" id="emi">
                    @include('partials.emi-widget', ['price' => $property->price])
                </section>
            @endif

            <section class="py-8">
                <livewire:property-reviews :property-id="$property->id" />
            </section>
        </div>

        {{-- Sidebar: contact --}}
        <aside class="lg:sticky lg:top-24 self-start space-y-4" id="inquiry">
            <div class="bg-white border border-mist rounded-[14px] p-6">
                @if($agentUser)
                    <div class="flex items-center gap-4 pb-5 border-b border-mist">
                        @if($agentProfile?->photo)
                            <img src="{{ asset('storage/' . $agentProfile->photo) }}" alt="" class="w-14 h-14 rounded-full object-cover">
                        @else
                            <span class="w-14 h-14 rounded-full bg-primary-100 text-primary-700 font-display font-bold text-xl flex items-center justify-center" aria-hidden="true">{{ Str::upper(Str::substr($agentUser->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <p class="text-sm text-[#667189]">Listed by</p>
                            <a href="{{ route('agents.show', $agentUser->id) }}" class="font-semibold text-neem hover:text-primary-600 truncate block">{{ $agentUser->name }}</a>
                            @if($agentProfile?->is_verified || $agentProfile?->kyc_status === 'verified')
                                <p class="text-xs font-semibold text-primary-600">Verified agent</p>
                            @endif
                        </div>
                    </div>
                @endif

                @if($cleanPhone)
                    <div class="grid grid-cols-2 gap-2 py-5 border-b border-mist">
                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode($waText) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 bg-[#25D366] hover:bg-[#1FBE5B] text-white font-semibold rounded-[10px] py-3">
                            WhatsApp
                        </a>
                        <a href="tel:+{{ $cleanPhone }}" class="btn-ghost">Call</a>
                    </div>
                @endif

                <form action="{{ route('properties.inquiry') }}" method="POST" class="pt-5 space-y-3">
                    @csrf
                    <h2 class="font-display text-xl font-bold text-neem">Ask about this property</h2>
                    <input type="hidden" name="property_id" value="{{ $property->id }}">
                    <div>
                        <label for="i-name" class="field-label">Name</label>
                        <input id="i-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required autocomplete="name" class="field @error('name') !border-red-400 @enderror">
                        @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="i-phone" class="field-label">Phone</label>
                        <input id="i-phone" type="tel" name="phone" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+91" class="field @error('phone') !border-red-400 @enderror">
                        @error('phone')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="i-email" class="field-label">Email</label>
                        <input id="i-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                        @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="i-message" class="field-label">Message</label>
                        <textarea id="i-message" name="message" rows="4" required class="field @error('message') !border-red-400 @enderror">{{ old('message', 'Hi, I\'m interested in this property. Is it still available, and when can I visit?') }}</textarea>
                        @error('message')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn-primary w-full">Send inquiry</button>
                    <p class="text-xs text-[#667189]">The agent gets your details and replies by phone or email.</p>
                </form>
            </div>
        </aside>
    </div>

    @if($similarProperties->count())
        <section class="pt-16">
            <h2 class="font-display text-3xl font-bold text-neem mb-6">Similar properties</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($similarProperties as $similar)
                    <div class="flex">@include('properties._card', ['property' => $similar])</div>
                @endforeach
            </div>
        </section>
    @endif
</div>

@if($property->city_id)
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
        <h2 class="font-display text-2xl font-bold text-neem mb-4">Explore more in {{ $cityName }}</h2>
        <ul class="flex flex-wrap gap-2">
            @if($property->property_type_id)
                <li><a href="{{ \App\Support\SeoUrl::listing($property->city_id, $property->property_type_id, $property->property_status_id) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">{{ \App\Support\SeoUrl::heading($cityName, $typeName, $property->status?->name) }}</a></li>
                <li><a href="{{ \App\Support\SeoUrl::listing($property->city_id, $property->property_type_id) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">{{ \App\Support\SeoUrl::heading($cityName, $typeName, null) }}</a></li>
            @endif
            @if($property->property_status_id)
                <li><a href="{{ \App\Support\SeoUrl::listing($property->city_id, null, $property->property_status_id) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">{{ \App\Support\SeoUrl::heading($cityName, null, $property->status?->name) }}</a></li>
            @endif
            <li><a href="{{ \App\Support\SeoUrl::listing($property->city_id) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">All property in {{ $cityName }}</a></li>
        </ul>
    </section>
@endif

@endsection
