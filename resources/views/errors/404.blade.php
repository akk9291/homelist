@extends('layouts.app')

@section('title', 'Page not found | ' . ($settings->site_name ?? 'Homelist'))
@section('robots', 'noindex, follow')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 pt-16 pb-8 text-center">
    <p class="font-display text-7xl font-bold text-primary-600 tabular">404</p>
    <h1 class="mt-4 font-display text-3xl sm:text-4xl font-bold text-neem">This page isn't available</h1>
    <p class="mt-3 text-lg text-[#6B7A74]">The listing may have been sold or removed, or the link is wrong. Search for similar properties instead.</p>

    <form action="{{ route('properties.search') }}" method="GET" class="mt-8 flex flex-col sm:flex-row gap-2 max-w-xl mx-auto">
        <label for="nf-keyword" class="sr-only">Locality, project or keyword</label>
        @php
            // Turn the missing URL into a starting search, e.g. /properties/3-bhk-villa-khandwa-road-indore -> "bhk villa khandwa road indore"
            $nfWords = collect(explode('-', \Illuminate\Support\Str::of(urldecode((string) request()->segment(request()->segments() ? count(request()->segments()) : 0)))->lower()->replaceMatches('/[^a-z0-9-]+/', '-')))
                ->reject(fn ($w) => $w === '' || is_numeric($w) || in_array($w, ['for', 'sale', 'rent', 'in', 'at', 'the', 'and', 'of', 'sq', 'ft', 'sqft', 'with', 'on', 'near', 'a']))
                ->take(5)->implode(' ');
        @endphp
        <input id="nf-keyword" type="search" name="keyword" value="{{ $nfWords }}" placeholder="Locality, project or keyword" class="field flex-1">
        <button type="submit" class="btn-primary !px-6">Search</button>
    </form>

    @php $nfCities = \Illuminate\Support\Facades\Cache::get('footer_cities', collect()); @endphp
    @if(count($nfCities))
        <ul class="mt-8 flex flex-wrap justify-center gap-2">
            @foreach($nfCities as $city)
                <li><a href="{{ \App\Support\SeoUrl::listing($city->id) }}" class="inline-block px-3 py-1.5 rounded-lg bg-white border border-mist text-sm text-neem hover:border-primary-300">Property in {{ $city->name }}</a></li>
            @endforeach
        </ul>
    @endif

    <p class="mt-8"><a href="{{ route('home') }}" class="text-primary-600 font-semibold hover:underline">Go to the home page</a></p>
</div>
@endsection
