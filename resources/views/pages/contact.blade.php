@extends('layouts.app')

@section('title', 'Contact us - ' . ($settings->site_name ?? 'Homelist'))

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12">
    <div class="grid lg:grid-cols-12 gap-12">
        <div class="lg:col-span-5">
            <h1 class="font-display text-4xl sm:text-5xl font-bold text-neem leading-tight">Talk to the {{ $settings->site_name ?? 'Homelist' }} team</h1>
            <p class="mt-4 text-lg text-[#6B7A74] max-w-md leading-relaxed">Questions about a listing, help choosing an area, or want to list your own property? Send a message and we'll reply within one working day.</p>

            <dl class="mt-10 space-y-6">
                @if($settings->contact_phone)
                    <div>
                        <dt class="text-sm text-[#6B7A74]">Phone</dt>
                        <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->contact_phone) }}" class="font-display text-2xl font-bold text-neem hover:text-primary-600 tabular">{{ $settings->contact_phone }}</a></dd>
                    </div>
                @endif
                @if($settings->contact_whatsapp)
                    <div>
                        <dt class="text-sm text-[#6B7A74]">WhatsApp</dt>
                        <dd><a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $settings->contact_whatsapp) }}" target="_blank" rel="noopener" class="font-semibold text-neem hover:text-primary-600 tabular">{{ $settings->contact_whatsapp }}</a></dd>
                    </div>
                @endif
                @if($settings->contact_email)
                    <div>
                        <dt class="text-sm text-[#6B7A74]">Email</dt>
                        <dd><a href="mailto:{{ $settings->contact_email }}" class="font-semibold text-neem hover:text-primary-600 break-all">{{ $settings->contact_email }}</a></dd>
                    </div>
                @endif
                @if($settings->contact_address)
                    <div>
                        <dt class="text-sm text-[#6B7A74]">Indore office</dt>
                        <dd class="text-neem leading-relaxed">{{ $settings->contact_address }}<br><span class="text-sm text-[#6B7A74]">Mon–Sat, 10 am – 7 pm</span></dd>
                    </div>
                @endif
                @if($settings->contact_address_nagpur)
                    <div>
                        <dt class="text-sm text-[#6B7A74]">Nagpur branch</dt>
                        <dd class="text-neem leading-relaxed">{{ $settings->contact_address_nagpur }}<br><span class="text-sm text-[#6B7A74]">Mon–Sat, 10 am – 6:30 pm</span></dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="lg:col-span-7">
            <form action="{{ route('contact.submit') }}" method="POST" class="bg-white border border-mist rounded-[14px] p-6 sm:p-8 space-y-5">
                @csrf
                <h2 class="font-display text-2xl font-bold text-neem">Send a message</h2>
                <div class="grid sm:grid-cols-2 gap-5">
                    <div>
                        <label for="c-name" class="field-label">Name</label>
                        <input id="c-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required autocomplete="name" class="field @error('name') !border-red-400 @enderror">
                        @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="c-email" class="field-label">Email</label>
                        <input id="c-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                        @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="c-phone" class="field-label">Phone <span class="font-normal text-[#6B7A74]">(optional)</span></label>
                        <input id="c-phone" type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel" placeholder="+91" class="field">
                    </div>
                    <div>
                        <label for="c-subject" class="field-label">Topic</label>
                        <select id="c-subject" name="subject" class="field">
                            @foreach(['Question about a listing', 'List my property', 'Become an agent', 'General question', 'Report a problem with the site'] as $topic)
                                <option value="{{ $topic }}" @selected(old('subject') === $topic)>{{ $topic }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="c-message" class="field-label">Message</label>
                    <textarea id="c-message" name="message" rows="6" required class="field @error('message') !border-red-400 @enderror" placeholder="Tell us what you're looking for: area, budget, timeline…">{{ old('message') }}</textarea>
                    @error('message')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-primary !px-8">Send message</button>
            </form>
        </div>
    </div>
</div>

@if($settings->map_embed_code)
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16">
        <div class="h-[420px] rounded-[14px] overflow-hidden border border-mist [&_iframe]:w-full [&_iframe]:h-full">
            {!! $settings->map_embed_code !!}
        </div>
    </div>
@endif
@endsection
