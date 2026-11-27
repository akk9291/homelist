@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $postImage = fn ($post) => $post->image
        ? (str_starts_with($post->image, 'http') ? $post->image : asset('storage/' . ltrim($post->image, '/')))
        : 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=900&q=75';
@endphp

@section('title', 'Property guides and news - ' . $siteName)

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
    <div class="max-w-3xl">
        <h1 class="font-display text-4xl sm:text-5xl font-bold text-neem leading-tight">Guides for buying, selling and renting</h1>
        <p class="mt-4 text-lg text-[#667189]">Practical advice on prices, paperwork and localities from the {{ $siteName }} team.</p>
    </div>

    @if($posts->count())
        @php $lead = $posts->first(); @endphp
        @if($posts->onFirstPage())
            <a href="{{ route('pages.blog.show', $lead->slug) }}" class="group mt-10 grid lg:grid-cols-2 gap-8 items-center bg-white border border-mist rounded-2xl overflow-hidden">
                <div class="aspect-[16/10] lg:aspect-auto lg:h-full bg-mist overflow-hidden">
                    <img src="{{ $postImage($lead) }}" alt="" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-500">
                </div>
                <div class="p-6 lg:p-10">
                    <p class="text-sm text-[#667189]">
                        {{ $lead->category?->name ?? 'Guide' }}@if($lead->published_at), {{ $lead->published_at->format('j M Y') }}@endif
                    </p>
                    <h2 class="mt-2 font-display text-3xl font-bold text-neem leading-tight group-hover:text-primary-600">{{ $lead->title }}</h2>
                    <p class="mt-3 text-[#3A4459] leading-relaxed">{{ Str::limit(strip_tags($lead->content), 220) }}</p>
                    <span class="mt-5 inline-block font-semibold text-primary-600">Read the article</span>
                </div>
            </a>
        @endif

        <div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($posts as $post)
                @continue($posts->onFirstPage() && $loop->first)
                <a href="{{ route('pages.blog.show', $post->slug) }}" class="group bg-white border border-mist rounded-[14px] overflow-hidden flex flex-col hover:border-primary-300">
                    <div class="aspect-[16/10] bg-mist overflow-hidden">
                        <img src="{{ $postImage($post) }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
                    </div>
                    <div class="p-5 flex flex-col flex-grow">
                        <p class="text-sm text-[#667189]">{{ $post->category?->name ?? 'Guide' }}@if($post->published_at), {{ $post->published_at->format('j M Y') }}@endif</p>
                        <h2 class="mt-1.5 font-display text-xl font-bold text-neem leading-snug group-hover:text-primary-600">{{ $post->title }}</h2>
                        <p class="mt-2 text-[#3A4459] text-sm leading-relaxed line-clamp-3">{{ Str::limit(strip_tags($post->content), 160) }}</p>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="mt-10">{{ $posts->links() }}</div>
    @else
        <div class="mt-10 grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($guides as $guide)
                <article class="bg-white border border-mist rounded-[14px] overflow-hidden flex flex-col">
                    <div class="aspect-[16/10] bg-mist overflow-hidden">
                        <img src="{{ $guide['image'] }}" alt="" loading="lazy" class="w-full h-full object-cover">
                    </div>
                    <div class="p-5 flex flex-col flex-grow">
                        <h2 class="font-display text-xl font-bold text-neem leading-snug">{{ $guide['title'] }}</h2>
                        <p class="mt-2 text-[#3A4459] text-sm leading-relaxed flex-grow">{{ $guide['excerpt'] }}</p>
                        <a href="{{ $guide['link'] }}" class="mt-4 font-semibold text-primary-600 hover:underline">{{ $guide['cta'] }}</a>
                    </div>
                </article>
            @endforeach
        </div>
        @auth
            @if(auth()->user()->hasAnyRole(['Super Admin', 'Admin', 'Content Manager']) || auth()->user()->role === 'admin')
                <p class="mt-8 text-sm text-[#667189]">Only you can see this note: publish posts from <a href="{{ url('/admin') }}" class="text-primary-600 font-semibold hover:underline">Admin → Blog posts</a> and they will replace these guides.</p>
            @endif
        @endauth
    @endif
</div>
@endsection
