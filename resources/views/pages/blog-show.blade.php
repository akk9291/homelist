@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $postImage = fn ($p) => $p->image
        ? (str_starts_with($p->image, 'http') ? $p->image : asset('storage/' . ltrim($p->image, '/')))
        : null;
    $hero = $postImage($post);
@endphp

@section('title', $post->title . ' - ' . $siteName)
@section('meta_description', Str::limit(strip_tags($post->content), 155))
@if($hero)
    @section('og_image', $hero)
@endif

@section('canonical', route('pages.blog.show', $post->slug))
@section('og_type', 'article')

@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@@context' => 'https://schema.org',
        '@@type' => 'BlogPosting',
        'headline' => Str::limit($post->title, 110, ''),
        'description' => Str::limit(strip_tags($post->content), 155),
        'image' => $hero,
        'datePublished' => optional($post->published_at ?? $post->created_at)->toAtomString(),
        'dateModified' => optional($post->updated_at)->toAtomString(),
        'author' => $post->author ? ['@@type' => 'Person', 'name' => $post->author->name] : ['@@type' => 'Organization', 'name' => $siteName],
        'publisher' => array_filter(['@@type' => 'Organization', 'name' => $siteName, 'logo' => $settings->site_logo ? ['@@type' => 'ImageObject', 'url' => asset('storage/' . $settings->site_logo)] : null]),
        'mainEntityOfPage' => route('pages.blog.show', $post->slug),
    ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 pt-10">
    <nav class="text-sm text-[#6B7A74]" aria-label="Breadcrumb">
        <a href="{{ route('pages.blog') }}" class="hover:text-neem">Blog</a>
        @if($post->category)<span aria-hidden="true"> / </span>{{ $post->category->name }}@endif
    </nav>
    <h1 class="mt-4 font-display text-4xl sm:text-5xl font-bold text-neem leading-tight">{{ $post->title }}</h1>
    <p class="mt-4 text-[#6B7A74]">
        @if($post->author)By {{ $post->author->name }}@endif
        @if($post->published_at)<span>{{ $post->author ? ', ' : '' }}{{ $post->published_at->format('j F Y') }}</span>@endif
    </p>

    @if($hero)
        <img src="{{ $hero }}" alt="" class="mt-8 w-full rounded-2xl aspect-[16/9] object-cover bg-mist">
    @endif

    <div class="mt-10 text-lg text-[#3D4A45] leading-[1.75] [&_p]:mb-5 [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-neem [&_h2]:mt-10 [&_h2]:mb-3 [&_h3]:font-display [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-neem [&_h3]:mt-8 [&_h3]:mb-2 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:mb-5 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:mb-5 [&_a]:text-primary-600 [&_a]:underline [&_img]:rounded-xl [&_img]:my-6 [&_blockquote]:border-l-4 [&_blockquote]:border-amber-500 [&_blockquote]:pl-5 [&_blockquote]:italic">
        {!! Str::contains($post->content, '<') ? $post->content : nl2br(e($post->content)) !!}
    </div>

    <div class="mt-12 bg-white border border-mist rounded-[14px] p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="font-semibold text-neem">Looking for a property?</p>
        <a href="{{ route('properties.index') }}" class="btn-primary">Browse listings</a>
    </div>
</article>

@if($related->count())
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16">
        <h2 class="font-display text-3xl font-bold text-neem mb-6">More guides</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($related as $item)
                <a href="{{ route('pages.blog.show', $item->slug) }}" class="group bg-white border border-mist rounded-[14px] overflow-hidden hover:border-primary-300">
                    @if($postImage($item))
                        <div class="aspect-[16/10] bg-mist overflow-hidden"><img src="{{ $postImage($item) }}" alt="" loading="lazy" class="w-full h-full object-cover"></div>
                    @endif
                    <div class="p-5">
                        <h3 class="font-display text-xl font-bold text-neem leading-snug group-hover:text-primary-600">{{ $item->title }}</h3>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif
@endsection
