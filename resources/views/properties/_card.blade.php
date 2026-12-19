@php
    $isSaved = auth()->check() && auth()->user()->favoriteProperties->contains($property->id);
    $inCompare = in_array($property->id, array_map('intval', session('compare_list', [])), true);
    $perSqft = ($property->area > 0 && $property->price > 0) ? \App\Models\Property::indianNumber($property->price / $property->area) : null;
    $location = collect([$property->city?->name, $property->state?->name])->filter()->implode(', ');
@endphp
<article class="group relative bg-white rounded-[14px] border border-mist overflow-hidden flex flex-col w-full hover:border-primary-300 hover:shadow-[0_8px_24px_-12px_rgba(19,33,60,.25)] transition">
    <div class="relative aspect-[4/3] bg-mist overflow-hidden">
        <img src="{{ $property->coverUrl('thumb') }}" alt="{{ $property->title }}" loading="lazy"
             class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">

        <div class="absolute top-3 left-3 right-24 flex flex-wrap gap-1.5">
            @if($property->status)
                <span class="bg-white text-neem text-xs font-semibold px-2.5 py-1 rounded-md shadow-sm">{{ $property->status->name }}</span>
            @endif
            @if($property->type)
                <span class="bg-neem/85 backdrop-blur text-white text-xs font-semibold px-2.5 py-1 rounded-md shadow-sm">{{ Str::ucfirst($property->type->name) }}</span>
            @endif
            @if($property->video_url && $property->youtubeId())
                <span class="inline-flex items-center gap-1 bg-[#FF0000] text-white text-xs font-semibold px-2 py-1 rounded-md shadow-sm">
                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14z"/></svg>
                    Video
                </span>
            @endif
            @if($property->featured)
                <span class="bg-amber-500 text-neem text-xs font-bold px-2.5 py-1 rounded-md shadow-sm">Featured</span>
            @endif
        </div>

        <div class="absolute top-3 right-3 z-10 flex gap-1.5">
            <a href="{{ route('wishlist.toggle', $property->id) }}"
               class="w-9 h-9 rounded-full bg-white/95 shadow-sm flex items-center justify-center hover:bg-white {{ $isSaved ? 'text-red-500' : 'text-neem' }}"
               aria-label="{{ $isSaved ? 'Remove from wishlist' : 'Save to wishlist' }}" title="{{ $isSaved ? 'Saved' : 'Save' }}">
                <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="{{ $isSaved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2"><path stroke-linejoin="round" d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg>
            </a>
            @unless($inCompare)
                <a href="{{ route('compare.add', $property->id) }}"
                   class="w-9 h-9 rounded-full bg-white/95 shadow-sm flex items-center justify-center hover:bg-white text-neem"
                   aria-label="Add to compare" title="Compare">
                    <svg class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 4v16M17 4v16M3 8h8M13 16h8"/></svg>
                </a>
            @endunless
        </div>
    </div>

    <div class="p-5 flex flex-col gap-2 flex-grow">
        <div class="flex items-baseline justify-between gap-3">
            <p class="font-display text-[22px] font-bold text-neem tabular leading-none">{{ $property->price_label }}</p>
            @if($perSqft)
                <p class="text-xs text-[#667189] tabular whitespace-nowrap">₹{{ $perSqft }}/sq ft</p>
            @endif
        </div>

        <h3 class="text-base font-semibold text-neem leading-snug line-clamp-2 font-sans tracking-normal">
            <a href="{{ route('properties.show', $property->slug) }}" class="after:absolute after:inset-0 focus:outline-none">{{ $property->title }}</a>
        </h3>

        @if($location)
            <p class="text-sm text-[#667189] flex items-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/></svg>
                <span class="truncate">{{ $location }}</span>
            </p>
        @endif

        <dl class="mt-auto pt-3 border-t border-mist flex gap-x-4 text-sm text-[#3A4459] whitespace-nowrap overflow-hidden">
            @if($property->bedrooms)
                <div><dt class="sr-only">Bedrooms</dt><dd><span class="font-semibold text-neem tabular">{{ $property->bedrooms }}</span> bed</dd></div>
            @endif
            @if($property->bathrooms)
                <div><dt class="sr-only">Bathrooms</dt><dd><span class="font-semibold text-neem tabular">{{ $property->bathrooms }}</span> bath</dd></div>
            @endif
            @if($property->area)
                <div><dt class="sr-only">Area</dt><dd><span class="font-semibold text-neem tabular">{{ number_format($property->area) }}</span> sq ft</dd></div>
            @endif
        </dl>
    </div>
</article>
