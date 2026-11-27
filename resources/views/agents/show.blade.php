@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $profile = $agent->agent;
    $name = Str::ucfirst($agent->name);
    $photo = $profile?->photo ? (str_starts_with($profile->photo, 'http') ? $profile->photo : asset('storage/' . ltrim($profile->photo, '/'))) : null;
    $verified = $profile?->is_verified || $profile?->kyc_status === 'verified';
    $phone = $profile?->phone ?: ($settings->contact_whatsapp ?: $settings->contact_phone);
    $cleanPhone = preg_replace('/[^0-9]/', '', (string) $phone);
    $cityLine = $agentCities->pluck('name')->implode(', ');
    // Skip placeholder bios left over from the WordPress import
    $about = trim((string) $profile?->about);
    $about = Str::startsWith(Str::lower($about), ['wordpress imported', 'imported agent']) ? '' : $about;
@endphp

@section('title', $name . ' - Property agent' . ($cityLine ? ' in ' . $agentCities->first()->name : '') . ' | ' . $siteName)
@section('meta_description', $name . ' has ' . $properties->total() . ' properties listed on ' . $siteName . ($cityLine ? ' in ' . $cityLine : '') . '.')

@section('canonical', route('agents.show', $agent->id) . ($properties->currentPage() > 1 ? '?page=' . $properties->currentPage() : ''))
@if($photo)
    @section('og_image', $photo)
@endif
@section('robots', $properties->total() ? '' : 'noindex, follow')

@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@@context' => 'https://schema.org',
        '@@type' => 'RealEstateAgent',
        'name' => $name,
        'url' => route('agents.show', $agent->id),
        'image' => $photo,
        'telephone' => $profile?->phone ?: null,
        'areaServed' => $agentCities->pluck('name')->values()->all() ?: null,
        'description' => $about ?: null,
        'aggregateRating' => $profile?->rating_count ? ['@@type' => 'AggregateRating', 'ratingValue' => (float) $profile->rating, 'reviewCount' => (int) $profile->rating_count] : null,
        'parentOrganization' => ['@@type' => 'Organization', 'name' => $siteName, 'url' => url('/')],
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="bg-neem text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16 flex flex-col md:flex-row md:items-center gap-8">
        @if($photo)
            <img src="{{ $photo }}" alt="{{ $name }}" class="w-28 h-28 md:w-36 md:h-36 rounded-full object-cover border-4 border-white/15">
        @else
            <span class="w-28 h-28 md:w-36 md:h-36 rounded-full bg-amber-500 text-neem font-display font-bold text-5xl flex items-center justify-center" aria-hidden="true">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
        @endif
        <div class="flex-grow">
            <h1 class="font-display text-4xl sm:text-5xl font-bold">{{ $name }}</h1>
            <p class="mt-2 text-[#D9E1EE] text-lg">
                {{ $verified ? 'Verified property agent' : 'Property agent' }}@if($cityLine) in {{ $cityLine }}@endif
            </p>
            <dl class="mt-6 flex flex-wrap gap-x-10 gap-y-3">
                <div>
                    <dt class="text-sm text-[#B8C3D6]">Active listings</dt>
                    <dd class="font-display text-3xl font-bold tabular">{{ number_format($properties->total()) }}</dd>
                </div>
                @if($profile?->rating_count)
                    <div>
                        <dt class="text-sm text-[#B8C3D6]">Rating</dt>
                        <dd class="font-display text-3xl font-bold tabular">{{ number_format($profile->rating, 1) }} <span class="text-base font-sans font-normal text-[#B8C3D6]">({{ $profile->rating_count }})</span></dd>
                    </div>
                @endif
            </dl>
        </div>
        @if($cleanPhone)
            <div class="flex flex-wrap gap-3">
                <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Hello ' . $name . ', I found your profile on ' . $siteName . '.') }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center bg-[#25D366] hover:bg-[#1FBE5B] text-white font-semibold rounded-[10px] px-6 py-3.5">WhatsApp</a>
                <a href="tel:+{{ $cleanPhone }}" class="inline-flex items-center justify-center bg-white/10 hover:bg-white/20 text-white font-semibold rounded-[10px] px-6 py-3.5 border border-white/20 tabular">Call</a>
            </div>
        @endif
    </div>
</section>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 grid grid-cols-1 lg:grid-cols-[1fr_360px] gap-10 lg:gap-14">
    <div class="min-w-0">
        @if($about)
            <section class="pb-10 mb-10 border-b border-mist">
                <h2 class="font-display text-2xl font-bold text-neem mb-3">About {{ $name }}</h2>
                <p class="text-[#3A4459] leading-relaxed max-w-[70ch]">{!! nl2br(e($about)) !!}</p>
            </section>
        @endif

        <section>
            <h2 class="font-display text-2xl sm:text-3xl font-bold text-neem mb-6">Listings by {{ $name }}</h2>
            @if($agentCities->count() > 1)
                <ul class="flex flex-wrap gap-2 mb-6">
                    @foreach($agentCities as $city)
                        <li><a href="{{ \App\Support\SeoUrl::listing($city->id) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">{{ $city->name }} <span class="text-[#667189] tabular">{{ $city->properties_count }}</span></a></li>
                    @endforeach
                </ul>
            @endif

            @if($properties->count())
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    @foreach($properties as $property)
                        <div class="flex">@include('properties._card', ['property' => $property])</div>
                    @endforeach
                </div>
                <div class="mt-10">{{ $properties->links() }}</div>
            @else
                <div class="bg-white border border-mist rounded-[14px] p-8 text-center">
                    <p class="font-semibold text-neem">No active listings right now.</p>
                    <p class="text-[#667189] mt-1">Send {{ $name }} a message to ask about upcoming properties.</p>
                </div>
            @endif
        </section>
    </div>

    <aside class="lg:sticky lg:top-24 self-start">
        <form action="{{ route('contact.submit') }}" method="POST" class="bg-white border border-mist rounded-[14px] p-6 space-y-3">
            @csrf
            <h2 class="font-display text-xl font-bold text-neem">Message {{ $name }}</h2>
            <input type="hidden" name="agent_id" value="{{ $agent->id }}">
            <input type="hidden" name="subject" value="Message to {{ $name }}">
            <div>
                <label for="a-name" class="field-label">Name</label>
                <input id="a-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required autocomplete="name" class="field @error('name') !border-red-400 @enderror">
                @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="a-email" class="field-label">Email</label>
                <input id="a-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="a-phone" class="field-label">Phone <span class="font-normal text-[#667189]">(optional)</span></label>
                <input id="a-phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+91" class="field">
            </div>
            <div>
                <label for="a-message" class="field-label">Message</label>
                <textarea id="a-message" name="message" rows="4" required class="field @error('message') !border-red-400 @enderror" placeholder="What are you looking for? Area, budget, timeline…">{{ old('message') }}</textarea>
                @error('message')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary w-full">Send message</button>
            <p class="text-xs text-[#667189]">Your message goes straight to {{ $name }}.</p>
        </form>
    </aside>
</div>
@endsection
