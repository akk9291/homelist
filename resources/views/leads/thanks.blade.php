@extends('layouts.app')

@php
    $isProperty = $kind === 'property';
    $isBuilder = $kind === 'builder';
    $name = session('lead_name');
@endphp

@section('title', ($isBuilder ? 'Registration received' : ($isProperty ? 'Property received' : 'Requirement received')) . ' - ' . ($settings->site_name ?? 'Homelist'))
@section('robots', 'noindex, follow')

@section('content')
<div class="max-w-2xl mx-auto px-4 sm:px-6 pt-16 text-center">
    <div class="mx-auto w-16 h-16 rounded-full bg-amber-100 flex items-center justify-center">
        <svg class="w-8 h-8 text-amber-700" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
    </div>
    <h1 class="mt-6 font-display text-4xl font-bold text-neem">{{ $name ? 'Thank you, ' . $name . '!' : 'Thank you!' }}</h1>
    <p class="mt-4 text-lg text-[#667189] leading-relaxed">
        @if($isBuilder)
            We've received your company details. Our team will call you to verify them, usually within one working day. Once approved, your builder page and projects go live on Homelist.
        @elseif($isProperty)
            We've received your property. Our team will call you to verify the details, usually within one working day, and then put it live.
        @else
            We've received your requirement. Our property experts will call you with matching options, usually within one working day.
        @endif
    </p>
    @if($settings->contact_phone)
        <p class="mt-3 text-[#667189]">Need it sooner? Call <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->contact_phone) }}" class="font-semibold text-neem hover:underline tabular">{{ $settings->contact_phone }}</a></p>
    @endif
    <div class="mt-10 flex flex-wrap justify-center gap-3">
        @if($isBuilder)
            <a href="{{ route('builders.index') }}" class="btn-primary">See builders &amp; projects</a>
            <a href="{{ route('home') }}" class="btn-ghost">Back to home</a>
        @else
        <a href="{{ route('properties.index') }}" class="btn-primary">Browse properties</a>
        @endif
        @if($isBuilder)
        @elseif($isProperty)
            <a href="{{ route('leads.property') }}" class="btn-ghost">Post another property</a>
        @else
            <a href="{{ route('leads.requirement') }}" class="btn-ghost">Post another requirement</a>
        @endif
    </div>
</div>
@endsection
