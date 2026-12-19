@extends('layouts.app')

@section('title', ($settings->site_name ?? 'Homelist') . ' - Property for sale and rent in ' . $popularCities->pluck('name')->take(3)->implode(', '))
@section('meta_description', 'Buy or rent flats, villas, plots, shops and offices in ' . $popularCities->pluck('name')->implode(', ') . '. ' . number_format($stats['properties']) . ' verified listings with prices, photos and direct agent contact.')

@push('head')
    @php
        $orgLd = array_filter([
            '@type' => 'RealEstateAgent',
            '@id' => url('/') . '#organization',
            'name' => $settings->site_name ?? 'Homelist',
            'url' => url('/'),
            'logo' => $settings->site_logo ? asset('storage/' . $settings->site_logo) : asset('images/logo.png'),
            'image' => asset('images/og-default.jpg'),
            'telephone' => $settings->contact_phone,
            'email' => $settings->contact_email,
            'address' => $settings->contact_address ? ['@type' => 'PostalAddress', 'streetAddress' => $settings->contact_address, 'addressCountry' => 'IN'] : null,
            'areaServed' => $popularCities->pluck('name')->values()->all(),
            'sameAs' => array_values(array_filter([$settings->social_facebook, $settings->social_twitter, $settings->social_instagram, $settings->social_youtube, $settings->social_linkedin], fn ($u) => $u && !in_array(rtrim($u, '/'), ['https://facebook.com', 'https://twitter.com', 'https://instagram.com', 'https://youtube.com', 'https://linkedin.com']))),
        ]);
        $siteLd = [
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'url' => url('/'),
            'name' => $settings->site_name ?? 'Homelist',
            'publisher' => ['@id' => url('/') . '#organization'],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('properties.search') . '?keyword={search_term_string}'], 'query-input' => 'required name=search_term_string'],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode(['@@context' => 'https://schema.org', '@@graph' => [$orgLd, $siteLd]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@php
    $heroListing = $featuredProperties->first() ?? $recentProperties->first();
    $cityNames = $popularCities->pluck('name')->filter()->values();
    $cityLine = $cityNames->count() > 1
        ? $cityNames->slice(0, -1)->implode(', ') . ' and ' . $cityNames->last()
        : ($cityNames->first() ?? 'Central India');
    $searchStatuses = $statuses->take(3);
    $budgets = [2500000 => '₹25 L', 5000000 => '₹50 L', 7500000 => '₹75 L', 10000000 => '₹1 Cr', 20000000 => '₹2 Cr', 50000000 => '₹5 Cr'];
    $typeImages = [
        'residential' => 'photo-1600585154340-be6161a56a0c',
        'commercial' => 'photo-1486406146926-c627a92ad1ab',
        'shop' => 'photo-1555421689-491a97ff2040',
        'farm-house' => 'photo-1500382017468-9049fed747ef',
        'hotel' => 'photo-1566073771259-6a8506099945',
        'office' => 'photo-1497366216548-37526070297c',
        'hostel-building' => 'photo-1555854877-bab0e564b8d5',
        'semi-commercial' => 'photo-1513694203232-719a280e022f',
        'industrial-land' => 'photo-1530089711124-9ca31fb9e863',
    ];
    $img = fn ($id, $w = 600) => "https://images.unsplash.com/{$id}?auto=format&fit=crop&w={$w}&q=75";
    $cityImages = [
        'indore' => 'photo-1627483262112-039e9a0a0f16',
        'nagpur' => 'photo-1582407947304-fd86f028f716',
        'bhopal' => 'photo-1605649487212-47bdab064df7',
        'pune' => 'photo-1601931145329-a5e2f754779f',
    ];
    $listingTabs = $featuredProperties->merge($recentProperties)->unique('id')->take(8);
    $tabStatuses = $statuses->filter(fn ($s) => $listingTabs->contains(fn ($p) => $p->property_status_id === $s->id))->take(3);
@endphp

@section('content')
{{-- Hero: a real listing photo behind the search, which is the page's main job --}}
<section class="relative bg-neem text-white overflow-hidden">
    @if($heroListing)
        <img src="{{ $heroListing->coverUrl('large') }}" alt="" class="absolute inset-0 w-full h-full object-cover" fetchpriority="high">
    @endif
    <div class="absolute inset-0 bg-gradient-to-r from-neem via-neem/90 to-neem/40" aria-hidden="true"></div>
    <div class="absolute inset-x-0 bottom-0 h-32 bg-gradient-to-t from-neem/80 to-transparent" aria-hidden="true"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12 lg:pt-28 lg:pb-16">
        <h1 class="font-display text-[42px] leading-[1.02] sm:text-6xl lg:text-[76px] font-bold text-white max-w-4xl">
            Find your next home in {{ $cityLine }}.
        </h1>
        <p class="mt-5 text-lg sm:text-xl text-[#D9E1EE] max-w-2xl leading-relaxed">
            Flats, villas, plots, shops and offices from local agents. Search by city, budget and property type.
        </p>

        <form action="{{ route('properties.search') }}" method="GET" class="mt-10 max-w-6xl"
              x-data="{ status: '{{ $searchStatuses->first()?->id }}' }">
            @if($searchStatuses->count() > 1)
                <div class="flex flex-wrap gap-2 mb-3" role="radiogroup" aria-label="Looking to">
                    @foreach($searchStatuses as $status)
                        <button type="button" role="radio" @click="status = '{{ $status->id }}'"
                                :aria-checked="(status === '{{ $status->id }}').toString()"
                                :class="status === '{{ $status->id }}' ? 'bg-white text-neem' : 'bg-white/10 text-white hover:bg-white/20'"
                                class="px-4 py-2 rounded-full text-sm font-semibold backdrop-blur transition-colors">{{ $status->name }}</button>
                    @endforeach
                </div>
                <input type="hidden" name="status_id" :value="status">
            @endif

            <div class="bg-white text-neem rounded-2xl shadow-2xl shadow-black/20 p-2 grid grid-cols-2 lg:grid-cols-[1.7fr_1fr_1fr_1fr_auto] lg:divide-x divide-mist">
                <label class="col-span-2 lg:col-span-1 px-4 py-2.5 rounded-xl hover:bg-paper focus-within:bg-paper">
                    <span class="block text-xs font-semibold text-[#667189]">Location or keyword</span>
                    <input type="search" name="keyword" placeholder="Vijay Nagar, 3 BHK, villa…" class="w-full bg-transparent text-base font-medium text-neem placeholder:text-[#98A3B5] focus:outline-none pt-0.5">
                </label>
                <label class="px-4 py-2.5 rounded-xl hover:bg-paper focus-within:bg-paper border-t border-mist lg:border-t-0">
                    <span class="block text-xs font-semibold text-[#667189]">City</span>
                    <select name="city_id" class="w-full bg-transparent text-base font-medium text-neem focus:outline-none pt-0.5 -ml-1">
                        <option value="">Any city</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="px-4 py-2.5 rounded-xl hover:bg-paper focus-within:bg-paper border-t border-mist lg:border-t-0">
                    <span class="block text-xs font-semibold text-[#667189]">Property type</span>
                    <select name="type_id" class="w-full bg-transparent text-base font-medium text-neem focus:outline-none pt-0.5 -ml-1">
                        <option value="">Any type</option>
                        @foreach($types as $type)
                            <option value="{{ $type->id }}">{{ Str::ucfirst($type->name) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="col-span-2 lg:col-span-1 px-4 py-2.5 rounded-xl hover:bg-paper focus-within:bg-paper border-t border-mist lg:border-t-0">
                    <span class="block text-xs font-semibold text-[#667189]">Budget</span>
                    <select name="price_max" class="w-full bg-transparent text-base font-medium text-neem focus:outline-none pt-0.5 -ml-1">
                        <option value="">Any budget</option>
                        @foreach($budgets as $value => $label)
                            <option value="{{ $value }}">Up to {{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="col-span-2 lg:col-span-1 !border-0 p-1 lg:pl-2">
                    <button type="submit" class="btn-accent w-full h-full min-h-[52px] !px-7 !rounded-xl text-base">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path stroke-linecap="round" d="m20 20-4-4"/></svg>
                        Search
                    </button>
                </div>
            </div>
        </form>

        <div class="mt-10 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
            <div class="grid grid-cols-3 w-full sm:w-auto bg-white/[.07] backdrop-blur-md border border-white/15 rounded-2xl divide-x divide-white/10">
                @foreach([
                    ['Listings', $stats['properties'], 'Homes, plots & shops', 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z', route('properties.index')],
                    ['Local agents', $stats['agents'], 'Verified & reviewed', 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zm13 9v-1a4 4 0 0 0-3-3.87M16 3.13a3.5 3.5 0 0 1 0 6.75', route('agents.index')],
                    ['Cities', $stats['cities'], 'Across MP & Maharashtra', 'M12 21s-7-6.2-7-11.5A7 7 0 0 1 12 2.5a7 7 0 0 1 7 7C19 14.8 12 21 12 21zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z', route('properties.index')],
                ] as [$label, $value, $note, $icon, $href])
                    <a href="{{ $href }}" class="group flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3.5 px-4 sm:px-6 py-4 first:rounded-l-2xl last:rounded-r-2xl hover:bg-white/[.06] transition-colors">
                        <span class="shrink-0 w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-amber-500 text-neem flex items-center justify-center shadow-[0_6px_18px_rgba(242,169,0,.25)]" aria-hidden="true">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                        </span>
                        <span class="min-w-0">
                            <span class="block font-display text-2xl sm:text-[1.9rem] font-bold leading-none tabular text-white">{{ number_format($value) }}<span class="text-amber-400">+</span></span>
                            <span class="block mt-1 text-sm font-semibold text-white/90">{{ $label }}</span>
                            <span class="hidden md:block text-xs text-[#B8C3D6] whitespace-nowrap">{{ $note }}</span>
                        </span>
                    </a>
                @endforeach
            </div>

            @if($heroListing)
                <a href="{{ route('properties.show', $heroListing->slug) }}" class="group flex items-center gap-4 bg-white/10 hover:bg-white/15 backdrop-blur-md border border-white/15 rounded-xl p-3 pr-5 max-w-md">
                    <img src="{{ $heroListing->coverUrl('thumb') }}" alt="" class="w-16 h-16 rounded-lg object-cover shrink-0">
                    <span class="min-w-0">
                        <span class="block text-xs text-[#B8C3D6]">Pictured: featured listing</span>
                        <span class="block font-semibold text-white truncate group-hover:underline">{{ $heroListing->title }}</span>
                        <span class="block font-display font-bold text-amber-400 tabular">{{ $heroListing->price_label }}</span>
                    </span>
                </a>
            @endif
        </div>
    </div>
</section>

{{-- Partner companies --}}
@if($partners->count())
<section class="border-b border-mist bg-white" aria-labelledby="partners-heading">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col md:flex-row md:items-center gap-5 md:gap-10">
        <h2 id="partners-heading" class="shrink-0 text-sm font-semibold text-[#667189] md:w-40 leading-snug">Trusted by builders and partners</h2>
        <div class="partner-marquee relative flex-1 overflow-hidden">
            <ul class="partner-track flex items-center w-max" style="--partner-speed: {{ max(20, $partners->count() * 6) }}s">
                @foreach(range(0, 5) as $copy)
                    @foreach($partners as $partner)
                        <li class="shrink-0 px-8 sm:px-10" @if($copy) aria-hidden="true" @endif>
                            @php $tag = $partner->website ? 'a' : 'span'; @endphp
                            <{{ $tag }} @if($partner->website) href="{{ $partner->website }}" target="_blank" rel="noopener nofollow" @if($copy) tabindex="-1" @endif @endif class="flex items-center h-12 text-[#667189] hover:text-neem transition-colors" title="{{ $partner->name }}">
                                @if($partner->logoUrl())
                                    <img src="{{ $partner->logoUrl() }}" alt="{{ $copy ? '' : $partner->name }}" class="h-10 sm:h-12 w-auto max-w-[160px] object-contain grayscale opacity-70 hover:grayscale-0 hover:opacity-100 transition" loading="lazy">
                                @else
                                    <span class="font-display text-xl sm:text-2xl font-bold whitespace-nowrap">{{ $partner->name }}</span>
                                @endif
                            </{{ $tag }}>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    </div>
</section>
@endif

{{-- Browse by type --}}
@if($types->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
    <div class="flex items-end justify-between gap-6 mb-8">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">Browse by property type</h2>
        <a href="{{ route('properties.index') }}" class="hidden sm:inline text-primary-600 font-semibold hover:underline">See all listings</a>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        @foreach($types->take(6) as $type)
            <a href="{{ \App\Support\SeoUrl::listing(null, $type->id) }}" class="group relative block aspect-[4/5] rounded-[14px] overflow-hidden bg-neem">
                <img src="{{ $typeCovers[$type->id] ?? $img($typeImages[$type->slug] ?? 'photo-1512917774080-9991f1c4c750', 500) }}" alt="{{ Str::ucfirst($type->name) }} property" loading="lazy" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-neem-900 via-neem-900/50 to-neem-900/5"></div>
                <div class="absolute inset-x-0 bottom-0 p-4">
                    <p class="font-display text-lg font-bold text-white leading-tight">{{ Str::ucfirst($type->name) }}</p>
                    <p class="text-sm text-[#D9E1EE] tabular">{{ number_format($type->properties_count) }} {{ Str::plural('listing', $type->properties_count) }}</p>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Listings --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20" x-data="{ tab: 'all' }">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-5 mb-8">
        <div>
            <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">New and featured</h2>
            <p class="mt-2 text-[#667189]">Fresh listings, with featured properties first.</p>
        </div>
        @if($tabStatuses->count() > 1)
            <div class="flex gap-1 bg-white border border-mist rounded-xl p-1 self-start sm:self-auto" role="tablist">
                <button type="button" role="tab" @click="tab = 'all'" :aria-selected="(tab === 'all').toString()" :class="tab === 'all' ? 'bg-neem text-white' : 'text-[#3A4459] hover:bg-paper'" class="px-4 py-2 rounded-lg text-sm font-semibold">All</button>
                @foreach($tabStatuses as $status)
                    <button type="button" role="tab" @click="tab = '{{ $status->id }}'" :aria-selected="(tab === '{{ $status->id }}').toString()" :class="tab === '{{ $status->id }}' ? 'bg-neem text-white' : 'text-[#3A4459] hover:bg-paper'" class="px-4 py-2 rounded-lg text-sm font-semibold">{{ $status->name }}</button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        @forelse($listingTabs as $property)
            <div class="flex" x-show="tab === 'all' || tab === '{{ $property->property_status_id }}'">
                @include('properties._card', ['property' => $property])
            </div>
        @empty
            <div class="col-span-full bg-white border border-mist rounded-[14px] p-10 text-center">
                <p class="font-semibold text-neem">No listings published yet.</p>
                <p class="text-[#667189] mt-1">Add a property in the admin panel and it will appear here.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-10">
        <a href="{{ route('properties.index') }}" class="btn-ghost">Browse all {{ number_format($stats['properties']) }} properties</a>
    </div>
</section>

{{-- Cities --}}
@if($popularCities->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
    <div class="flex items-end justify-between gap-6 mb-8">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">Popular cities</h2>
        <a href="{{ route('properties.index') }}" class="hidden sm:inline text-primary-600 font-semibold hover:underline">All locations</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach($popularCities as $city)
            <a href="{{ \App\Support\SeoUrl::listing($city->id) }}" class="group relative block rounded-[14px] overflow-hidden aspect-[3/4] sm:aspect-[4/5] bg-neem">
                <img src="{{ $cityCovers[$city->id] ?? $img($cityImages[$city->slug] ?? 'photo-1477959858617-67f85cf4f1df', 700) }}" alt="Property in {{ $city->name }}" loading="lazy" class="absolute inset-0 w-full h-full object-cover opacity-90 group-hover:opacity-100 group-hover:scale-105 transition duration-700">
                <div class="absolute inset-0 bg-gradient-to-t from-neem-900 via-neem-900/50 to-neem-900/5"></div>
                <div class="absolute bottom-0 inset-x-0 p-5 text-white">
                    <h3 class="font-display text-3xl font-bold">{{ $city->name }}</h3>
                    <p class="text-[#D9E1EE] tabular">{{ number_format($city->properties_count) }} {{ Str::plural('property', $city->properties_count) }}</p>
                </div>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- Agents --}}
@if($agents->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
    <div class="grid lg:grid-cols-12 gap-10">
        <div class="lg:col-span-4">
            <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">Agents who know the area</h2>
            <p class="mt-3 text-[#667189] leading-relaxed max-w-sm">Message an agent directly from their profile, or ask about any listing on its page.</p>
        </div>
        <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach($agents as $agent)
                <a href="{{ route('agents.show', $agent->user_id) }}" class="flex items-center gap-4 bg-white border border-mist rounded-[14px] p-4 hover:border-primary-300 transition-colors">
                    @if($agent->photo)
                        <img src="{{ asset('storage/' . $agent->photo) }}" alt="" class="w-14 h-14 rounded-full object-cover">
                    @else
                        <span class="w-14 h-14 rounded-full bg-primary-100 text-primary-700 font-display font-bold text-xl flex items-center justify-center" aria-hidden="true">{{ Str::upper(Str::substr($agent->user?->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0">
                        <p class="font-semibold text-neem truncate">{{ Str::ucfirst($agent->user?->name) }}
                            @if($agent->is_verified || $agent->kyc_status === 'verified')
                                <span class="ml-1 text-xs font-semibold text-primary-600">Verified</span>
                            @endif
                        </p>
                        <p class="text-sm text-[#667189] tabular">{{ $agent->properties_count }} active {{ Str::plural('listing', $agent->properties_count) }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Testimonials (approved in admin) --}}
@if($testimonials->count())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
    <div class="flex items-end justify-between gap-6 mb-8">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">What buyers say</h2>
        <a href="{{ route('agents.index') }}#reviews" class="text-primary-600 font-semibold hover:underline shrink-0">Read all reviews</a>
    </div>
    <div class="grid md:grid-cols-3 gap-4">
        @foreach($testimonials as $t)
            <figure class="bg-white border border-mist rounded-[14px] p-6 flex flex-col">
                <div class="text-amber-500 tracking-wide" aria-label="{{ $t->rating }} out of 5 stars">{{ str_repeat('★', (int) $t->rating) }}<span class="text-mist">{{ str_repeat('★', 5 - (int) $t->rating) }}</span></div>
                <blockquote class="mt-3 text-neem leading-relaxed">“{{ Str::limit($t->message, 280) }}”</blockquote>
                <figcaption class="pt-4 mt-auto border-t border-mist text-sm flex items-center gap-3">
                    @if($t->photoUrl())
                        <img src="{{ $t->photoUrl() }}" alt="" class="w-9 h-9 rounded-full object-cover">
                    @endif
                    <span>
                        <span class="font-semibold text-neem">{{ $t->name }}</span>@if($t->context)<span class="text-[#667189]">, {{ $t->context }}</span>@endif
                    </span>
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
@endif

{{-- Owners and agents --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24">
    <div class="bg-amber-500 rounded-2xl px-6 py-10 sm:px-12 sm:py-14 grid md:grid-cols-[1fr_auto] gap-8 items-center">
        <div>
            <h2 class="font-display text-3xl sm:text-[40px] leading-tight font-bold text-neem max-w-2xl">Selling or renting out a property?</h2>
            <p class="mt-3 text-neem/80 text-lg max-w-xl">Create an agent account to list properties, upload photos and floor plans, and get buyer inquiries on WhatsApp and email.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('register', ['role' => 'agent']) }}" class="inline-flex items-center justify-center bg-neem text-white font-semibold rounded-[10px] px-6 py-3.5 hover:bg-neem-700">Create agent account</a>
            <a href="{{ route('pages.contact') }}" class="inline-flex items-center justify-center border border-neem/30 text-neem font-semibold rounded-[10px] px-6 py-3.5 hover:bg-white/30">Talk to us</a>
        </div>
    </div>
</section>
@endsection
