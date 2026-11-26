@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $month = now('Asia/Kolkata')->format('F Y');
    $avatar = function ($agent) {
        $photo = $agent->photo ?? null;
        return $photo ? \App\Models\Property::publicUrl($photo) : null;
    };
    $star = '<path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3L2.9 9.5l6.3-.9z"/>';
@endphp

@section('title', 'Property agents and client reviews | ' . $siteName)
@section('meta_description', 'Meet ' . $siteName . ' property agents, see this month\'s best agents, and read reviews from buyers and tenants' . ($ratingAvg ? ' (average ' . $ratingAvg . '/5)' : '') . '.')

@push('head')
    @if($testimonials->count())
        <script type="application/ld+json">{!! json_encode([
            '@@context' => 'https://schema.org',
            '@@type' => 'RealEstateAgent',
            'name' => $siteName,
            'url' => url('/'),
            'aggregateRating' => ['@@type' => 'AggregateRating', 'ratingValue' => $ratingAvg, 'reviewCount' => $testimonials->count(), 'bestRating' => 5],
            'review' => $testimonials->take(10)->map(fn ($t) => [
                '@@type' => 'Review',
                'author' => ['@@type' => 'Person', 'name' => $t->name],
                'reviewRating' => ['@@type' => 'Rating', 'ratingValue' => $t->rating, 'bestRating' => 5],
                'reviewBody' => $t->message,
                'datePublished' => optional($t->approved_at ?? $t->created_at)->toDateString(),
            ])->values()->all(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endif
@endpush

@section('content')
<section class="bg-neem text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20 grid lg:grid-cols-12 gap-10 items-end">
        <div class="lg:col-span-7">
            <h1 class="font-display text-[40px] leading-[1.05] sm:text-6xl font-bold">Agents and client reviews</h1>
            <p class="mt-5 text-lg text-[#D6EBE1] max-w-2xl leading-relaxed">Find an agent who knows your area, see who helped the most buyers this month, and read what clients say about working with us.</p>
            <nav class="mt-7 flex flex-wrap gap-2 text-sm font-semibold" aria-label="On this page">
                <a href="#best" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20">Best this month</a>
                <a href="#reviews" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20">Reviews</a>
                <a href="#share" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20">Write a review</a>
                <a href="#all-agents" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20">All agents</a>
            </nav>
        </div>
        <dl class="lg:col-span-5 grid grid-cols-3 gap-6 lg:pl-10 lg:border-l border-white/15">
            <div>
                <dt class="text-sm text-[#B9CCC4]">Agents</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($agents->total()) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B9CCC4]">Reviews</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ number_format($testimonials->count()) }}</dd>
            </div>
            <div>
                <dt class="text-sm text-[#B9CCC4]">Average rating</dt>
                <dd class="font-display text-3xl sm:text-4xl font-bold tabular">{{ $ratingAvg ? number_format($ratingAvg, 1) : '–' }}<span class="text-lg text-[#B9CCC4]">/5</span></dd>
            </div>
        </dl>
    </div>
</section>

{{-- Best agents this month --}}
<section id="best" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 scroll-mt-24">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
        <div>
            <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">Best agents of {{ $month }}</h2>
            <p class="mt-2 text-[#6B7A74]">Ranked by inquiries, site visits, new listings and client reviews this month. Updates through the month.</p>
        </div>
        <details class="text-sm text-[#3D4A45] sm:text-right">
            <summary class="cursor-pointer font-semibold text-primary-600">How the ranking works</summary>
            <ul class="mt-2 space-y-0.5 text-left">
                <li>Site visit booked: 4 points</li>
                <li>Buyer inquiry: 3 points</li>
                <li>New listing published: 2 points</li>
                <li>Approved client testimonial: 5 points</li>
                <li>Property review: 1 point, plus its star rating</li>
            </ul>
        </details>
    </div>

    @if($topAgents->count())
        <ol class="grid md:grid-cols-3 gap-4">
            @foreach($topAgents as $i => $row)
                @php
                    $a = $row['agent'];
                    $name = Str::ucfirst($a->user?->name);
                    $photo = $avatar($a);
                    $facts = array_filter([
                        $row['inquiries'] ? $row['inquiries'] . ' ' . Str::plural('inquiry', $row['inquiries']) : null,
                        $row['bookings'] ? $row['bookings'] . ' site ' . Str::plural('visit', $row['bookings']) : null,
                        $row['listings'] ? $row['listings'] . ' new ' . Str::plural('listing', $row['listings']) : null,
                        $row['testimonials'] ? $row['testimonials'] . ' client ' . Str::plural('review', $row['testimonials']) : null,
                        $row['reviews'] ? $row['reviews'] . ' property ' . Str::plural('review', $row['reviews']) . ($row['rating'] ? ' (' . $row['rating'] . '★)' : '') : null,
                    ]);
                @endphp
                <li class="relative rounded-2xl p-6 flex flex-col {{ $i === 0 ? 'bg-amber-500 text-neem' : 'bg-white border border-mist' }}">
                    <span class="absolute top-5 right-5 font-display text-5xl font-bold tabular {{ $i === 0 ? 'text-neem/25' : 'text-mist' }}" aria-hidden="true">{{ $i + 1 }}</span>
                    <span class="sr-only">Rank {{ $i + 1 }}:</span>
                    <div class="flex items-center gap-4">
                        @if($photo)
                            <img src="{{ $photo }}" alt="" class="w-16 h-16 rounded-full object-cover {{ $i === 0 ? 'ring-4 ring-white/60' : '' }}">
                        @else
                            <span class="w-16 h-16 rounded-full font-display font-bold text-2xl flex items-center justify-center {{ $i === 0 ? 'bg-neem text-amber-400' : 'bg-primary-100 text-primary-700' }}" aria-hidden="true">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0">
                            <h3 class="font-display text-xl font-bold leading-tight truncate">{{ $name }}</h3>
                            <p class="text-sm {{ $i === 0 ? 'text-neem/75' : 'text-[#6B7A74]' }}">{{ $i === 0 ? 'Agent of the month' : number_format($a->properties_count) . ' active listings' }}</p>
                        </div>
                    </div>
                    <ul class="mt-5 flex flex-wrap gap-1.5 text-sm">
                        @foreach($facts as $fact)
                            <li class="px-2.5 py-1 rounded-md {{ $i === 0 ? 'bg-white/40' : 'bg-paper' }}">{{ $fact }}</li>
                        @endforeach
                    </ul>
                    <p class="pt-4 mt-auto border-t {{ $i === 0 ? 'border-neem/15' : 'border-mist' }} flex items-baseline justify-between">
                        <span class="text-sm">{{ number_format($row['score']) }} points</span>
                        <a href="{{ route('agents.show', $a->user_id) }}" class="font-semibold underline-offset-4 hover:underline">View profile</a>
                    </p>
                </li>
            @endforeach
        </ol>
    @else
        <div class="bg-white border border-mist rounded-[14px] p-8 text-center">
            <p class="font-semibold text-neem">The {{ $month }} ranking starts as agents receive inquiries and site visits.</p>
            <p class="mt-1 text-[#6B7A74]">Check back in a few days.</p>
        </div>
    @endif
</section>

{{-- Testimonials --}}
<section id="reviews" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 scroll-mt-24">
    <div class="flex items-end justify-between gap-6 mb-8">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">What clients say</h2>
        @if($ratingAvg)
            <p class="flex items-center gap-2 text-neem">
                <span class="flex text-amber-500" aria-hidden="true">@for($s = 1; $s <= 5; $s++)<svg class="w-5 h-5 {{ $s <= round($ratingAvg) ? '' : 'opacity-25' }}" viewBox="0 0 24 24" fill="currentColor">{!! $star !!}</svg>@endfor</span>
                <span class="font-semibold tabular">{{ number_format($ratingAvg, 1) }} out of 5</span>
                <span class="text-[#6B7A74] tabular">({{ $testimonials->count() }})</span>
            </p>
        @endif
    </div>

    @if($testimonials->count())
        <div class="columns-1 md:columns-2 lg:columns-3 gap-4 [&>*]:mb-4">
            @foreach($testimonials as $t)
                <figure class="break-inside-avoid bg-white border border-mist rounded-[14px] p-6 {{ $t->is_featured ? 'border-amber-300' : '' }}">
                    <div class="flex text-amber-500" role="img" aria-label="{{ $t->rating }} out of 5 stars">
                        @for($s = 1; $s <= 5; $s++)<svg class="w-4 h-4 {{ $s <= $t->rating ? '' : 'opacity-25' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $star !!}</svg>@endfor
                    </div>
                    <blockquote class="mt-3 text-neem leading-relaxed">“{{ $t->message }}”</blockquote>
                    <figcaption class="mt-5 pt-4 border-t border-mist flex items-center gap-3">
                        @if($t->photoUrl())
                            <img src="{{ $t->photoUrl() }}" alt="" class="w-10 h-10 rounded-full object-cover" loading="lazy">
                        @else
                            <span class="w-10 h-10 rounded-full bg-primary-100 text-primary-700 font-display font-bold flex items-center justify-center" aria-hidden="true">{{ Str::upper(Str::substr($t->name, 0, 1)) }}</span>
                        @endif
                        <span class="min-w-0 text-sm">
                            <span class="block font-semibold text-neem">{{ $t->name }}</span>
                            @if($t->context)<span class="block text-[#6B7A74]">{{ $t->context }}</span>@endif
                            @if($t->agent)
                                <span class="block text-[#6B7A74]">Helped by <a href="{{ route('agents.show', $t->agent_id) }}" class="text-primary-600 hover:underline">{{ Str::ucfirst($t->agent->name) }}</a></span>
                            @endif
                        </span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @else
        <div class="bg-white border border-mist rounded-[14px] p-8 text-center">
            <p class="font-semibold text-neem">No reviews published yet.</p>
            <p class="mt-1 text-[#6B7A74]">Bought or rented through {{ $siteName }}? Be the first to share your experience.</p>
        </div>
    @endif
</section>

{{-- Submit a testimonial --}}
<section id="share" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 scroll-mt-24">
    <div class="grid lg:grid-cols-12 gap-10">
        <div class="lg:col-span-4">
            <h2 class="font-display text-3xl font-bold text-neem leading-tight">Share your experience</h2>
            <p class="mt-3 text-[#6B7A74] leading-relaxed">Bought, sold or rented a property with us? Tell other buyers how it went. Reviews appear here after our team checks them.</p>
            <p class="mt-3 text-sm text-[#6B7A74]">Your email and phone are never shown publicly.</p>
        </div>
        <form action="{{ route('testimonials.store') }}" method="POST" class="lg:col-span-8 bg-white border border-mist rounded-[14px] p-6 sm:p-8 space-y-5"
              x-data="{ rating: {{ (int) old('rating', 5) }}, hover: 0 }">
            @csrf
            {{-- Honeypot for spam bots --}}
            <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <fieldset>
                <legend class="field-label">Your rating</legend>
                <input type="hidden" name="rating" :value="rating">
                <div class="flex gap-1" @mouseleave="hover = 0">
                    @for($s = 1; $s <= 5; $s++)
                        <button type="button" @click="rating = {{ $s }}" @mouseenter="hover = {{ $s }}" :aria-pressed="(rating === {{ $s }}).toString()"
                                class="p-1 rounded-md transition-colors" :class="(hover || rating) >= {{ $s }} ? 'text-amber-500' : 'text-mist'"
                                aria-label="{{ $s }} {{ Str::plural('star', $s) }}">
                            <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $star !!}</svg>
                        </button>
                    @endfor
                    <span class="ml-2 self-center text-sm text-[#6B7A74] tabular" x-text="rating + ' out of 5'"></span>
                </div>
            </fieldset>

            <div class="grid sm:grid-cols-2 gap-5">
                <div>
                    <label for="t-name" class="field-label">Your name</label>
                    <input id="t-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="100" autocomplete="name" class="field @error('name') !border-red-400 @enderror">
                    @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="t-context" class="field-label">What did you do? <span class="font-normal text-[#6B7A74]">(optional)</span></label>
                    <input id="t-context" type="text" name="context" value="{{ old('context') }}" maxlength="150" placeholder="e.g. Bought a 3 BHK in Vijay Nagar, Indore" class="field">
                </div>
            </div>

            <div>
                <label for="t-message" class="field-label">Your review</label>
                <textarea id="t-message" name="message" rows="5" required minlength="20" maxlength="1500" class="field @error('message') !border-red-400 @enderror" placeholder="How was the search, the agent, the paperwork?">{{ old('message') }}</textarea>
                @error('message')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>

            <div class="grid sm:grid-cols-3 gap-5">
                <div>
                    <label for="t-agent" class="field-label">Agent who helped <span class="font-normal text-[#6B7A74]">(optional)</span></label>
                    <select id="t-agent" name="agent_id" class="field">
                        <option value="">Not sure / none</option>
                        @foreach($agentOptions as $opt)
                            <option value="{{ $opt->user_id }}" @selected((int) old('agent_id', request('agent')) === $opt->user_id)>{{ Str::ucfirst($opt->user?->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="t-email" class="field-label">Email <span class="font-normal text-[#6B7A74]">(optional)</span></label>
                    <input id="t-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                    @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="t-phone" class="field-label">Phone <span class="font-normal text-[#6B7A74]">(optional)</span></label>
                    <input id="t-phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+91" class="field">
                </div>
            </div>

            <button type="submit" class="btn-primary !px-8">Submit review</button>
        </form>
    </div>
</section>

{{-- Directory --}}
<section id="all-agents" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-20 scroll-mt-24">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-5 mb-8">
        <h2 class="font-display text-3xl sm:text-4xl font-bold text-neem">All agents</h2>
        <form action="{{ route('agents.index') }}#all-agents" method="GET" class="flex flex-col sm:flex-row gap-2">
            <label class="sr-only" for="a-q">Agent name</label>
            <input id="a-q" type="search" name="q" value="{{ request('q') }}" placeholder="Search by name" class="field sm:!w-56">
            <label class="sr-only" for="a-city">City</label>
            <select id="a-city" name="city" class="field sm:!w-44">
                <option value="">All cities</option>
                @foreach($cities as $c)
                    <option value="{{ $c->id }}" @selected((int) request('city') === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Find agents</button>
        </form>
    </div>

    @if($agents->count())
        <ul class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            @foreach($agents as $a)
                @php $name = Str::ucfirst($a->user?->name); $photo = $avatar($a); @endphp
                <li>
                    <a href="{{ route('agents.show', $a->user_id) }}" class="flex items-center gap-4 bg-white border border-mist rounded-[14px] p-4 hover:border-primary-300 transition-colors h-full">
                        @if($photo)
                            <img src="{{ $photo }}" alt="" class="w-14 h-14 rounded-full object-cover shrink-0" loading="lazy">
                        @else
                            <span class="w-14 h-14 shrink-0 rounded-full bg-primary-100 text-primary-700 font-display font-bold text-xl flex items-center justify-center" aria-hidden="true">{{ Str::upper(Str::substr($name, 0, 1)) }}</span>
                        @endif
                        <span class="min-w-0">
                            <span class="block font-semibold text-neem truncate">{{ $name }}</span>
                            <span class="block text-sm text-[#6B7A74] tabular">{{ number_format($a->properties_count) }} active {{ Str::plural('listing', $a->properties_count) }}</span>
                            @if(!empty($agentCities[$a->user_id]))<span class="block text-sm text-[#6B7A74] truncate">{{ $agentCities[$a->user_id] }}</span>@endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-10">{{ $agents->fragment('all-agents')->links() }}</div>
    @else
        <div class="bg-white border border-mist rounded-[14px] p-8 text-center">
            <p class="font-semibold text-neem">No agents match that search.</p>
            <a href="{{ route('agents.index') }}#all-agents" class="mt-3 inline-block text-primary-600 font-semibold hover:underline">Show all agents</a>
        </div>
    @endif
</section>
@endsection
