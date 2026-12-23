{{-- One project card. Params: $project (with builder loaded), $showBuilder (default true) --}}
@php
    $showBuilder = $showBuilder ?? true;
    $wa = preg_replace('/[^0-9]/', '', $settings->contact_whatsapp ?: $settings->contact_phone ?: '');
    if (strlen($wa) === 10) { $wa = '91' . $wa; }
    $waText = 'Hi, I am interested in ' . $project->name . ' by ' . $project->builder->name . ' (Homelist): ' . route('projects.show', $project->slug);
    $icons = [
        'plots' => 'M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20zM9 4v13.5M15 6.5V20',
        'apartments' => 'M4 21V4.5A1.5 1.5 0 0 1 5.5 3h8A1.5 1.5 0 0 1 15 4.5V21M15 9h3.5a1.5 1.5 0 0 1 1.5 1.5V21M3 21h18M8 7h3M8 11h3M8 15h3',
        'villas' => 'm3 11 9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z',
        'township' => 'M2 21h20M4 21v-7l4-3 4 3v7M12 21V11l5-4 5 4v10M7 17h2M16 14h2M16 17h2',
        'commercial' => 'M3.5 9 5 4h14l1.5 5M4 9v11h16V9M3 9h18M9.5 20v-5h5v5',
    ];
    $group = $project->typeGroup();
    $statusClass = match ($project->status) {
        'ready_to_move' => 'bg-emerald-50 text-emerald-700',
        'under_construction' => 'bg-amber-100 text-amber-800',
        'coming_soon' => 'bg-sky-50 text-sky-700',
        default => '',
    };
    $price = $project->priceLabel();
@endphp
<article class="group relative bg-white rounded-[14px] border border-mist flex flex-col w-full overflow-hidden hover:border-primary-300 hover:shadow-[0_8px_24px_-12px_rgba(19,33,60,.25)] transition">
    @if($project->coverUrl())
        <a href="{{ route('projects.show', $project->slug) }}" class="block aspect-[16/9] bg-mist overflow-hidden" tabindex="-1" aria-hidden="true">
            <img src="{{ $project->coverUrl() }}" alt="" loading="lazy" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
        </a>
    @endif
    <div class="p-5 flex flex-col flex-1">
        <div class="flex items-start gap-3">
            <span class="shrink-0 w-11 h-11 rounded-xl bg-paper text-neem flex items-center justify-center" aria-hidden="true">
                <svg class="w-[22px] h-[22px]" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icons[$group] ?? 'M4 21V8l8-5 8 5v13M3 21h18M9 21v-6h6v6' }}"/></svg>
            </span>
            <div class="min-w-0 flex flex-wrap gap-1.5 pt-0.5">
                @if($project->category)
                    <span class="text-xs font-semibold text-[#3A4459] bg-paper border border-mist rounded-md px-2 py-0.5">{{ $project->category }}</span>
                @endif
                @if($project->statusLabel())
                    <span class="text-xs font-semibold rounded-md px-2 py-0.5 {{ $statusClass }}">{{ $project->statusLabel() }}</span>
                @endif
                @if($project->is_featured)
                    <span class="text-xs font-bold rounded-md px-2 py-0.5 bg-amber-500 text-neem">Featured</span>
                @endif
            </div>
        </div>

        <h3 class="mt-4 font-display text-xl font-bold text-neem leading-snug">
            <a href="{{ route('projects.show', $project->slug) }}" class="hover:text-primary-500">{{ $project->name }}</a>
        </h3>
        @if($showBuilder)
            <p class="mt-1 text-sm text-[#667189]">by <a href="{{ route('builders.show', $project->builder->slug) }}" class="font-medium text-[#3A4459] hover:text-neem hover:underline">{{ $project->builder->name }}</a></p>
        @endif
        @if($project->location)
            <p class="mt-3 flex gap-1.5 text-sm text-[#3A4459]">
                <svg class="shrink-0 w-4 h-4 mt-0.5 text-[#667189]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                <span>{{ $project->location }}</span>
            </p>
        @endif
        @if($price || $project->configurations || ($project->units_count ?? 0))
            <p class="mt-2 text-sm text-[#3A4459]">
                @if($price)<span class="font-semibold text-neem tabular">{{ $price }}</span>@endif
                @if($price && $project->configurations)<span class="text-mist mx-1" aria-hidden="true">|</span>@endif
                {{ $project->configurations }}
                @if($project->units_count ?? 0)
                    <span class="block text-primary-500 font-medium">{{ $project->units_count }} {{ Str::plural('unit', $project->units_count) }} listed</span>
                @endif
            </p>
        @endif

        <div class="mt-auto pt-5 flex items-center gap-2">
            <a href="{{ route('projects.show', $project->slug) }}" class="flex-1 inline-flex items-center justify-center rounded-lg bg-neem text-white text-sm font-semibold px-3 py-2.5 hover:bg-primary-700">View project</a>
            @if($wa)
                <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" class="notranslate w-10 h-10 shrink-0 rounded-lg border border-mist flex items-center justify-center text-[#25D366] hover:bg-paper" aria-label="Ask about {{ $project->name }} on WhatsApp" title="WhatsApp" translate="no">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 018.413 3.488 11.82 11.82 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                </a>
            @endif
            <a href="{{ $project->mapUrl() }}" target="_blank" rel="noopener" class="w-10 h-10 shrink-0 rounded-lg border border-mist flex items-center justify-center text-neem hover:bg-paper" aria-label="{{ $project->name }} on Google Maps" title="View on map">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            </a>
        </div>
    </div>
</article>
