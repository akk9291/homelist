@extends('layouts.app')

@php
    $siteName = $settings->site_name ?? 'Homelist';
    $chip = 'flex items-center justify-center text-center px-3 py-2.5 rounded-[10px] border border-mist bg-white text-sm font-semibold text-[#3A4459] cursor-pointer transition-colors hover:border-primary-300 peer-checked:border-neem peer-checked:bg-neem peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-neem/40';
@endphp

@section('title', 'Post your property for free - sell or rent out | ' . $siteName)
@section('meta_description', 'Post your flat, house, plot, shop or office on ' . $siteName . ' for free. Owners, brokers and builders can list property for sale or rent and get calls from genuine buyers and tenants.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 lg:pt-14">
    <div class="grid lg:grid-cols-12 gap-10 lg:gap-14">
        <div class="lg:col-span-4">
            <p class="inline-flex items-center gap-2 rounded-full bg-amber-100 text-amber-800 text-sm font-semibold px-3 py-1">Free for owners, brokers and builders</p>
            <h1 class="mt-4 font-display text-4xl sm:text-5xl font-bold text-neem leading-[1.05]">Post your property</h1>
            <p class="mt-4 text-lg text-[#667189] leading-relaxed">Tell us about the property you want to sell or rent out. Our team checks the details, calls you to confirm, and puts it live on {{ $siteName }}.</p>

            <ol class="mt-10 space-y-6">
                @foreach([
                    ['Fill in the form', 'Takes about two minutes. Photos are optional but get far more calls.'],
                    ['We call you to verify', 'Usually the same working day, from ' . ($settings->contact_phone ?: 'our office') . '.'],
                    ['Your listing goes live', 'Buyers and tenants contact you directly by call or WhatsApp.'],
                ] as $i => [$title, $text])
                    <li class="flex gap-4">
                        <span class="shrink-0 w-9 h-9 rounded-full bg-neem text-white font-display font-bold flex items-center justify-center">{{ $i + 1 }}</span>
                        <div>
                            <p class="font-semibold text-neem">{{ $title }}</p>
                            <p class="text-sm text-[#667189] mt-0.5">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-10 rounded-[14px] bg-white border border-mist p-5">
                <p class="font-semibold text-neem">Looking to buy or rent instead?</p>
                <p class="text-sm text-[#667189] mt-1">Tell us what you need and we'll send matching properties.</p>
                <a href="{{ route('leads.requirement') }}" class="mt-3 inline-flex font-semibold text-primary-600 hover:underline">Post your requirement</a>
            </div>
        </div>

        <div class="lg:col-span-8">
            <form action="{{ route('leads.property.store') }}" method="POST" enctype="multipart/form-data"
                  class="bg-white border border-mist rounded-2xl p-6 sm:p-8 space-y-8"
                  x-data="{ category: '{{ old('category', 'residential') }}', purpose: '{{ old('purpose', 'sell') }}', files: [] }">
                @csrf
                <div class="hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                {{-- About you --}}
                <fieldset class="space-y-5">
                    <legend class="font-display text-xl font-bold text-neem">Your details</legend>
                    <div>
                        <p class="field-label" id="ut-label">I am</p>
                        <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-labelledby="ut-label">
                            @foreach(\App\Models\PropertySubmission::USER_TYPES as $val => $label)
                                <label class="relative">
                                    <input type="radio" name="user_type" value="{{ $val }}" class="peer sr-only" @checked(old('user_type', 'owner') === $val)>
                                    <span class="{{ $chip }}">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-5">
                        <div>
                            <label for="pp-name" class="field-label">Your name <span class="text-red-600">*</span></label>
                            <input id="pp-name" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="100" autocomplete="name" class="field @error('name') !border-red-400 @enderror">
                            @error('name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pp-phone" class="field-label">Mobile number <span class="text-red-600">*</span></label>
                            <input id="pp-phone" type="tel" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required inputmode="tel" autocomplete="tel" placeholder="98XXX XXXXX" class="field tabular @error('phone') !border-red-400 @enderror">
                            @error('phone')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pp-email" class="field-label">Email <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="pp-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                            @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- The property --}}
                <fieldset class="space-y-5 pt-8 border-t border-mist">
                    <legend class="font-display text-xl font-bold text-neem">The property</legend>
                    <div>
                        <p class="field-label" id="pu-label">I want to</p>
                        <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-labelledby="pu-label">
                            @foreach(\App\Models\PropertySubmission::PURPOSES as $val => $label)
                                <label class="relative">
                                    <input type="radio" name="purpose" value="{{ $val }}" x-model="purpose" class="peer sr-only" @checked(old('purpose', 'sell') === $val)>
                                    <span class="{{ $chip }}">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="field-label" id="cat-label">Property category</p>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2" role="radiogroup" aria-labelledby="cat-label">
                            @foreach(\App\Models\PropertySubmission::CATEGORIES as $val => $label)
                                <label class="relative">
                                    <input type="radio" name="category" value="{{ $val }}" x-model="category" class="peer sr-only" @checked(old('category', 'residential') === $val)>
                                    <span class="{{ $chip }}">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label for="pp-type" class="field-label">Property type</label>
                            <select id="pp-type" name="property_type_id" class="field">
                                <option value="">Choose a type</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" @selected(old('property_type_id') == $type->id)>{{ $type->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pp-city" class="field-label">City <span class="text-red-600">*</span></label>
                            <select id="pp-city" name="city_id" required class="field @error('city_id') !border-red-400 @enderror">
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
                            <label for="pp-locality" class="field-label">Locality / area / colony <span class="text-red-600">*</span></label>
                            <input id="pp-locality" type="text" name="locality" value="{{ old('locality') }}" required maxlength="160" placeholder="e.g. Vijay Nagar, Scheme 54" class="field @error('locality') !border-red-400 @enderror">
                            @error('locality')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pp-address" class="field-label">Project / building / street <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="pp-address" type="text" name="address" value="{{ old('address') }}" maxlength="255" class="field">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-3 gap-5">
                        <div x-data="{ v: '{{ old('expected_price') }}' }">
                            <label for="pp-price" class="field-label"><span x-text="purpose === 'sell' ? 'Expected price (₹)' : 'Monthly rent (₹)'">Expected price (₹)</span> <span class="text-red-600">*</span></label>
                            <input id="pp-price" type="number" name="expected_price" x-model="v" min="1000" step="1" required inputmode="numeric" class="field tabular @error('expected_price') !border-red-400 @enderror">
                            <p class="text-xs text-[#667189] mt-1 tabular" x-show="v >= 1000" x-cloak x-text="(v >= 1e7 ? '₹' + (v / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr' : v >= 1e5 ? '₹' + (v / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' Lakh' : '₹' + Number(v).toLocaleString('en-IN'))"></p>
                            @error('expected_price')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pp-area" class="field-label">Area (sq ft) <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="pp-area" type="number" name="area_sqft" value="{{ old('area_sqft') }}" min="1" inputmode="numeric" class="field tabular">
                        </div>
                        <div x-show="category === 'residential'">
                            <label for="pp-bed" class="field-label">Bedrooms</label>
                            <select id="pp-bed" name="bedrooms" class="field">
                                <option value="">Not applicable</option>
                                @foreach([1, 2, 3, 4, 5, 6] as $b)
                                    <option value="{{ $b }}" @selected(old('bedrooms') == $b)>{{ $b }}{{ $b === 6 ? '+' : '' }} BHK</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="pp-desc" class="field-label">Describe the property <span class="font-normal text-[#667189]">(optional)</span></label>
                        <textarea id="pp-desc" name="description" rows="4" maxlength="3000" placeholder="Floor, facing, furnishing, parking, nearby landmarks, possession date…" class="field">{{ old('description') }}</textarea>
                    </div>

                    <div>
                        <p class="field-label">Photos <span class="font-normal text-[#667189]">(optional, up to 8, 5 MB each)</span></p>
                        <label for="pp-photos" class="flex flex-col items-center justify-center gap-2 rounded-[14px] border-2 border-dashed border-mist hover:border-primary-300 bg-paper px-4 py-8 text-center cursor-pointer">
                            <svg class="w-8 h-8 text-[#98A3B5]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5V18a2.25 2.25 0 0 0 2.25 2.25h13.5A2.25 2.25 0 0 0 21 18v-1.5M7.5 9 12 4.5m0 0L16.5 9M12 4.5V15"/></svg>
                            <span class="font-semibold text-neem">Choose photos</span>
                            <span class="text-sm text-[#667189]" x-text="files.length ? files.length + (files.length === 1 ? ' photo selected' : ' photos selected') : 'JPG, PNG or WebP'">JPG, PNG or WebP</span>
                        </label>
                        <input id="pp-photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="files = Array.from($event.target.files).slice(0, 8)">
                        @error('photos')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        @error('photos.*')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </fieldset>

                <div class="pt-8 border-t border-mist space-y-5">
                    <label class="flex items-start gap-3 text-sm text-[#3A4459]">
                        <input type="checkbox" name="consent" value="1" required class="mt-0.5 w-4 h-4 rounded border-mist accent-[#13213C]" @checked(old('consent'))>
                        <span>I agree to be contacted by {{ $siteName }} by call, SMS or WhatsApp about this property.</span>
                    </label>
                    @error('consent')<p class="text-sm text-red-600 -mt-3">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-primary w-full sm:w-auto sm:px-10">Post property for free</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
