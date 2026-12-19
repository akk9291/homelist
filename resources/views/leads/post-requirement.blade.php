@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $chip = 'flex items-center justify-center text-center px-3 py-2.5 rounded-[10px] border border-mist bg-white text-sm font-semibold text-[#3A4459] cursor-pointer transition-colors hover:border-primary-300 peer-checked:border-neem peer-checked:bg-neem peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-neem/40';
    $budgets = \App\Models\PropertyRequirement::budgetOptions();
@endphp

@section('title', 'Post your property requirement - buy or rent | ' . $siteName)
@section('meta_description', 'Tell ' . $siteName . ' what property you want to buy or rent: flat, house, plot, shop or office, your city, area and budget. Our team calls you with matching properties.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 lg:pt-14">
    <div class="grid lg:grid-cols-12 gap-10 lg:gap-14">
        <div class="lg:col-span-4">
            <h1 class="font-display text-4xl sm:text-5xl font-bold text-neem leading-[1.05]">Tell us what you're looking for</h1>
            <p class="mt-4 text-lg text-[#667189] leading-relaxed">Share your requirement once. Our property experts search listed and unlisted options and call you with the ones that match.</p>

            <ul class="mt-10 space-y-4 text-[#3A4459]">
                @foreach([
                    'No charge to post a requirement',
                    'Only matching properties, no spam',
                    'Site visits arranged at your convenience',
                ] as $point)
                    <li class="flex gap-3">
                        <svg class="w-5 h-5 mt-0.5 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                        <span>{{ $point }}</span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-10 rounded-[14px] bg-white border border-mist p-5">
                <p class="font-semibold text-neem">Want to sell or rent out?</p>
                <p class="text-sm text-[#667189] mt-1">List your property for free and get calls from buyers and tenants.</p>
                <a href="{{ route('leads.property') }}" class="mt-3 inline-flex font-semibold text-primary-600 hover:underline">Post your property</a>
            </div>
        </div>

        <div class="lg:col-span-8">
            <form action="{{ route('leads.requirement.store') }}" method="POST"
                  class="bg-white border border-mist rounded-2xl p-6 sm:p-8 space-y-8"
                  x-data="{ looking: '{{ old('looking_to', request('looking_to', 'buy')) }}' }">
                @csrf
                <div class="hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                <fieldset class="space-y-5">
                    <legend class="font-display text-xl font-bold text-neem">What do you need?</legend>
                    <div>
                        <p class="field-label" id="lt-label">I want to</p>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" role="radiogroup" aria-labelledby="lt-label">
                            @foreach(\App\Models\PropertyRequirement::LOOKING_TO as $val => $label)
                                <label class="relative">
                                    <input type="radio" name="looking_to" value="{{ $val }}" x-model="looking" class="peer sr-only">
                                    <span class="{{ $chip }}">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label for="pr-kind" class="field-label">Property type <span class="text-red-600">*</span></label>
                            <select id="pr-kind" name="property_kind" required class="field">
                                @foreach(\App\Models\PropertyRequirement::KINDS as $val => $label)
                                    <option value="{{ $val }}" @selected(old('property_kind') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pr-city" class="field-label">City <span class="text-red-600">*</span></label>
                            <select id="pr-city" name="city_id" required class="field @error('city_id') !border-red-400 @enderror">
                                <option value="">Choose a city</option>
                                <optgroup label="Popular cities">
                                    @foreach($cities->where('popular', true) as $city)
                                        <option value="{{ $city['id'] }}" @selected(old('city_id') == $city['id'])>{{ $city['name'] }}</option>
                                    @endforeach
                                </optgroup>
                                @if($cities->where('popular', false)->count())
                                    <optgroup label="Other cities">
                                        @foreach($cities->where('popular', false) as $city)
                                            <option value="{{ $city['id'] }}" @selected(old('city_id') == $city['id'])>{{ $city['name'] }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            @error('city_id')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pr-locality" class="field-label">Preferred areas <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="pr-locality" type="text" name="locality" value="{{ old('locality') }}" maxlength="160" placeholder="e.g. Vijay Nagar, Nipania, Bypass" class="field">
                        </div>
                        <div>
                            <label for="pr-budget" class="field-label">Budget</label>
                            <select id="pr-budget" name="budget" class="field">
                                <option value="">Choose a budget</option>
                                <template x-if="looking === 'buy' || looking === 'invest'">
                                    <optgroup label="Purchase budget">
                                        @foreach($budgets['buy'] as $val => $label)
                                            <option value="{{ $val }}" @selected(old('budget') === $val)>{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                </template>
                                <template x-if="looking === 'rent' || looking === 'lease'">
                                    <optgroup label="Monthly rent">
                                        @foreach($budgets['rent'] as $val => $label)
                                            <option value="{{ $val }}" @selected(old('budget') === $val)>{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <p class="field-label" id="tl-label">When are you planning to move or buy?</p>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2" role="radiogroup" aria-labelledby="tl-label">
                            @foreach(\App\Models\PropertyRequirement::TIMELINES as $val => $label)
                                <label class="relative">
                                    <input type="radio" name="timeline" value="{{ $val }}" class="peer sr-only" @checked(old('timeline') === $val)>
                                    <span class="{{ $chip }}">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="pr-details" class="field-label">Anything else? <span class="font-normal text-[#667189]">(optional)</span></label>
                        <textarea id="pr-details" name="details" rows="3" maxlength="2000" placeholder="BHK, floor, furnishing, near school or office, ready to move…" class="field">{{ old('details') }}</textarea>
                    </div>
                </fieldset>

                <fieldset class="space-y-5 pt-8 border-t border-mist">
                    <legend class="font-display text-xl font-bold text-neem">Your details</legend>
                    <div class="grid sm:grid-cols-3 gap-5">
                        <div>
                            <label for="pr-name" class="field-label">Full name <span class="text-red-600">*</span></label>
                            <input id="pr-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="100" autocomplete="name" class="field @error('name') !border-red-400 @enderror">
                            @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pr-phone" class="field-label">Mobile number <span class="text-red-600">*</span></label>
                            <input id="pr-phone" type="tel" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required inputmode="tel" autocomplete="tel" placeholder="98XXX XXXXX" class="field tabular @error('phone') !border-red-400 @enderror">
                            @error('phone')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pr-email" class="field-label">Email <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="pr-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                            @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                <div class="pt-8 border-t border-mist space-y-5">
                    <label class="flex items-start gap-3 text-sm text-[#3A4459]">
                        <input type="checkbox" name="consent" value="1" required class="mt-0.5 w-4 h-4 rounded border-mist accent-[#13213C]" @checked(old('consent'))>
                        <span>I agree to be contacted by {{ $siteName }} by call, SMS or WhatsApp about my requirement.</span>
                    </label>
                    @error('consent')<p class="text-sm text-red-600 -mt-3">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-primary w-full sm:w-auto sm:px-10">Submit requirement</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
