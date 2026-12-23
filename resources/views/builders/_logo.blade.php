{{-- Builder logo, or a monogram tile when there is none. Params: $builder, $size (Tailwind size classes) --}}
@php $size = $size ?? 'w-14 h-14 text-lg'; $dark = $dark ?? false; @endphp
@if($builder->logoUrl())
    <span class="{{ $size }} shrink-0 rounded-xl bg-white border border-mist flex items-center justify-center overflow-hidden p-1.5">
        <img src="{{ $builder->logoUrl() }}" alt="{{ $builder->name }} logo" loading="lazy" class="max-w-full max-h-full object-contain">
    </span>
@else
    <span class="{{ $size }} shrink-0 rounded-xl {{ $dark ? 'bg-white/10 ring-1 ring-white/25' : 'bg-neem' }} text-amber-400 font-display font-bold flex items-center justify-center tracking-tight" aria-hidden="true">{{ $builder->initials() }}</span>
@endif
