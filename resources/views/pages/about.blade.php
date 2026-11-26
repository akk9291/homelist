@extends('layouts.app')

@php $siteName = $settings->site_name ?? 'Homelist'; @endphp

@section('title', 'About us - ' . $siteName)
@section('meta_description', $siteName . ' lists homes, plots, shops and offices across Madhya Pradesh and Maharashtra, with direct contact to local agents.')

@section('content')
<section class="bg-neem text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid lg:grid-cols-12 gap-12 items-end">
        <div class="lg:col-span-7">
            <h1 class="font-display text-[42px] leading-[1.05] sm:text-6xl font-bold">Local property, listed honestly.</h1>
            <p class="mt-6 text-lg sm:text-xl text-[#D6EBE1] max-w-2xl leading-relaxed">
                {{ $siteName }} connects buyers and tenants with agents who know their neighbourhoods across Madhya Pradesh and Maharashtra. Every listing shows the price, the area and who to call.
            </p>
        </div>
        <dl class="lg:col-span-5 grid grid-cols-3 gap-6 lg:pl-10 lg:border-l border-white/15">
            <div>
                <dt class="text-sm text-[#B9CCC4]">Listings</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($stats['properties']) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B9CCC4]">Agents</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($stats['agents']) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B9CCC4]">Cities</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($stats['cities']) }}</dd>
            </div>
        </dl>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 grid lg:grid-cols-12 gap-12">
    <div class="lg:col-span-5">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem leading-tight">What we do</h2>
    </div>
    <div class="lg:col-span-7 space-y-5 text-lg text-[#3D4A45] leading-relaxed max-w-[65ch]">
        <p>We started as a small listing site for Indore and grew into a marketplace for flats, villas, plots, shops, offices and farm houses across Central India and beyond.</p>
        <p>Buyers search by city, budget and property type, compare up to three properties side by side, and work out their EMI on every listing. When something looks right, they message or call the agent directly. We don't sit in the middle of the conversation.</p>
        <p>Agents and owners get a dashboard to publish listings with photos and floor plans, and receive inquiries by email and WhatsApp.</p>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
    <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem mb-8">How it works for buyers</h2>
    <ol class="grid md:grid-cols-3 gap-4">
        @foreach([
            ['Search', 'Filter by city, type, budget, bedrooms and amenities. Prices are shown in lakh and crore with the rate per sq ft.'],
            ['Shortlist', 'Save properties to your wishlist and compare up to three side by side.'],
            ['Talk to the agent', 'Send an inquiry, WhatsApp or call the listing agent directly to arrange a visit.'],
        ] as $i => $step)
            <li class="bg-white border border-mist rounded-[14px] p-6">
                <span class="w-9 h-9 rounded-full bg-amber-500 text-neem font-display font-bold flex items-center justify-center tabular">{{ $i + 1 }}</span>
                <h3 class="mt-4 font-display text-xl font-bold text-neem">{{ $step[0] }}</h3>
                <p class="mt-2 text-[#3D4A45] leading-relaxed">{{ $step[1] }}</p>
            </li>
        @endforeach
    </ol>
</section>

{{-- Our team (managed in admin: CMS & Blog > Team members) --}}
@php
    $isAdmin = auth()->check() && (auth()->user()->role === 'admin' || (method_exists(auth()->user(), 'hasAnyRole') && auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'Content Manager'])));
@endphp
@if($team->count())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20" id="team">
        <div class="max-w-2xl mb-8">
            <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">The people behind {{ $siteName }}</h2>
            <p class="mt-3 text-[#6B7A74] text-lg">Call or message any of us directly.</p>
        </div>
        <ul class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-x-5 gap-y-10">
            @foreach($team as $member)
                <li>
                    <div class="aspect-[4/5] rounded-[14px] overflow-hidden bg-mist">
                        @if($member->photoUrl())
                            <img src="{{ $member->photoUrl() }}" alt="{{ $member->name }}" class="w-full h-full object-cover" loading="lazy">
                        @else
                            <div class="w-full h-full flex items-center justify-center bg-primary-100 text-primary-700 font-display text-6xl font-bold" aria-hidden="true">{{ Str::upper(Str::substr($member->name, 0, 1)) }}</div>
                        @endif
                    </div>
                    <h3 class="mt-4 font-display text-xl font-bold text-neem">{{ $member->name }}</h3>
                    @if($member->designation)
                        <p class="text-primary-600 font-medium">{{ $member->designation }}</p>
                    @endif
                    @if($member->bio)
                        <p class="mt-2 text-sm text-[#3D4A45] leading-relaxed">{{ $member->bio }}</p>
                    @endif
                    @if($member->phone || $member->email || $member->linkedin)
                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                            @if($member->phone)
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $member->phone) }}" class="font-semibold text-neem hover:text-primary-600 tabular">Call</a>
                            @endif
                            @if($member->email)
                                <a href="mailto:{{ $member->email }}" class="font-semibold text-neem hover:text-primary-600">Email</a>
                            @endif
                            @if($member->linkedin)
                                <a href="{{ $member->linkedin }}" target="_blank" rel="noopener" class="font-semibold text-neem hover:text-primary-600">LinkedIn</a>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@elseif($isAdmin)
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20" id="team">
        <div class="border-2 border-dashed border-mist rounded-2xl p-8 text-center">
            <h2 class="font-display text-2xl font-bold text-neem">Your team section is empty</h2>
            <p class="mt-2 text-[#6B7A74]">Only admins see this message. Add team members and they will appear here for visitors.</p>
            <a href="{{ url('/admin/team-members/create') }}" class="btn-primary mt-5 inline-flex">Add a team member</a>
        </div>
    </section>
@endif

@if($topCities->count())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem mb-8">Where our listings are</h2>
        <ul class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach($topCities as $city)
                <li>
                    <a href="{{ \App\Support\SeoUrl::listing($city->id) }}" class="block bg-white border border-mist rounded-[14px] p-4 hover:border-primary-300">
                        <span class="block font-semibold text-neem">{{ $city->name }}</span>
                        <span class="text-sm text-[#6B7A74] tabular">{{ number_format($city->properties_count) }} listings</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20">
    <div class="bg-white border border-mist rounded-2xl p-8 sm:p-12 grid md:grid-cols-[1fr_auto] gap-8 items-center">
        <div>
            <h2 class="font-display text-3xl font-bold text-neem">Have a property to list?</h2>
            <p class="mt-2 text-[#3D4A45] text-lg max-w-xl">Create an agent account and start receiving inquiries, or talk to our team first.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('register', ['role' => 'agent']) }}" class="btn-primary !px-6 !py-3.5">Create agent account</a>
            <a href="{{ route('pages.contact') }}" class="btn-ghost !px-6 !py-3.5">Contact us</a>
        </div>
    </div>
</section>
@endsection
