@extends('layouts.app')

@php $siteName = $settings->site_name ?? 'Homelist'; @endphp

@section('title', 'Register your building company | ' . $siteName)
@section('meta_description', 'Builders and developers: get a free company page on ' . $siteName . ' with all your projects, and receive verified enquiries from home buyers in Indore, Jaipur and nearby cities.')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 lg:pt-14">
    <div class="grid lg:grid-cols-12 gap-10 lg:gap-14">
        <div class="lg:col-span-4">
            <p class="inline-flex items-center gap-2 rounded-full bg-amber-100 text-amber-800 text-sm font-semibold px-3 py-1">For builders and developers</p>
            <h1 class="mt-4 font-display text-4xl sm:text-5xl font-bold text-neem leading-[1.05]">Register your company</h1>
            <p class="mt-4 text-lg text-[#667189] leading-relaxed">Get your own page on {{ $siteName }}, like the builders on our <a href="{{ route('builders.index') }}" class="text-neem font-semibold underline underline-offset-4">builders &amp; projects</a> page, with every project you're selling.</p>

            <ol class="mt-10 space-y-6">
                @foreach([
                    ['Send your company details', 'Your company, contact person and the projects you want listed.'],
                    ['We verify and set up your page', 'Our team calls you, collects photos and brochures, and adds your projects.'],
                    ['Your page goes live', 'Buyers find your projects and their enquiries come to you through our team.'],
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
                <p class="font-semibold text-neem">Selling just one flat or plot?</p>
                <p class="text-sm text-[#667189] mt-1">Owners and brokers can post a single property instead.</p>
                <a href="{{ route('leads.property') }}" class="mt-3 inline-flex font-semibold text-neem underline underline-offset-4">Post your property</a>
            </div>
        </div>

        <div class="lg:col-span-8">
            <form action="{{ route('builders.register.store') }}" method="POST" enctype="multipart/form-data"
                  class="bg-white border border-mist rounded-2xl p-6 sm:p-8 space-y-8" x-data="{ logo: '' }">
                @csrf
                <div class="hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="company_url" tabindex="-1" autocomplete="off"></label></div>

                <fieldset class="space-y-5">
                    <legend class="font-display text-xl font-bold text-neem">Company</legend>
                    <div class="grid sm:grid-cols-2 gap-5">
                        <div class="sm:col-span-2">
                            <label for="br-company" class="field-label">Company name <span class="text-red-600">*</span></label>
                            <input id="br-company" type="text" name="company_name" value="{{ old('company_name') }}" required maxlength="150" autocomplete="organization" placeholder="e.g. Shree Developers" class="field @error('company_name') !border-red-400 @enderror">
                            @error('company_name')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="br-city" class="field-label">City <span class="text-red-600">*</span></label>
                            <input id="br-city" type="text" name="city" value="{{ old('city') }}" required maxlength="80" list="br-cities" placeholder="Indore" class="field @error('city') !border-red-400 @enderror">
                            <datalist id="br-cities">@foreach($cities as $c)<option value="{{ $c }}">@endforeach</datalist>
                            @error('city')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="br-since" class="field-label">In business since <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="br-since" type="number" name="since_year" value="{{ old('since_year') }}" min="1900" max="{{ date('Y') }}" inputmode="numeric" placeholder="2005" class="field tabular @error('since_year') !border-red-400 @enderror">
                            @error('since_year')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="br-web" class="field-label">Website <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="br-web" type="url" name="website" value="{{ old('website') }}" maxlength="200" placeholder="https://" class="field @error('website') !border-red-400 @enderror">
                            @error('website')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="br-rera" class="field-label">RERA number <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="br-rera" type="text" name="rera_number" value="{{ old('rera_number') }}" maxlength="80" class="field @error('rera_number') !border-red-400 @enderror">
                            @error('rera_number')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="br-about" class="field-label">About the company <span class="font-normal text-[#667189]">(optional)</span></label>
                            <textarea id="br-about" name="about" rows="3" maxlength="3000" placeholder="What you build, where, and for how long" class="field">{{ old('about') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="field-label">Logo <span class="font-normal text-[#667189]">(optional, up to 2 MB)</span></p>
                            <label for="br-logo" class="flex items-center gap-4 rounded-[14px] border-2 border-dashed border-mist hover:border-primary-300 bg-paper px-4 py-4 cursor-pointer">
                                <svg class="shrink-0 w-8 h-8 text-[#98A3B5]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5V18a2.25 2.25 0 0 0 2.25 2.25h13.5A2.25 2.25 0 0 0 21 18v-1.5M7.5 9 12 4.5m0 0L16.5 9M12 4.5V15"/></svg>
                                <span>
                                    <span class="block font-semibold text-neem">Choose logo</span>
                                    <span class="block text-sm text-[#667189]" x-text="logo || 'JPG, PNG or WebP'">JPG, PNG or WebP</span>
                                </span>
                            </label>
                            <input id="br-logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="logo = $event.target.files[0]?.name || ''">
                            @error('logo')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="pt-8 border-t border-mist space-y-5">
                    <legend class="font-display text-xl font-bold text-neem">Contact person</legend>
                    <div class="grid sm:grid-cols-2 gap-5">
                        <div>
                            <label for="br-person" class="field-label">Name <span class="text-red-600">*</span></label>
                            <input id="br-person" type="text" name="contact_person" value="{{ old('contact_person', auth()->user()?->name) }}" required maxlength="100" autocomplete="name" class="field @error('contact_person') !border-red-400 @enderror">
                            @error('contact_person')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="br-email" class="field-label">Email <span class="font-normal text-[#667189]">(optional)</span></label>
                            <input id="br-email" type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="150" autocomplete="email" class="field @error('email') !border-red-400 @enderror">
                            @error('email')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            @include('partials.phone-otp', ['name' => 'phone', 'id' => 'br-phone', 'label' => 'Mobile number', 'value' => old('phone', auth()->user()?->phone), 'error' => $errors->first('phone')])
                        </div>
                    </div>
                </fieldset>

                <fieldset class="pt-8 border-t border-mist space-y-3">
                    <legend class="font-display text-xl font-bold text-neem">Your projects</legend>
                    <label for="br-projects" class="field-label">Projects you want listed <span class="font-normal text-[#667189]">(optional)</span></label>
                    <textarea id="br-projects" name="projects" rows="5" maxlength="3000" placeholder="One per line: project name, type, location, status&#10;e.g. Shree Greens, plots, Super Corridor Indore, ready to move" class="field">{{ old('projects') }}</textarea>
                    <p class="text-sm text-[#667189]">Our team will collect photos, prices and brochures from you when we call.</p>
                </fieldset>

                <div class="pt-8 border-t border-mist space-y-5">
                    <label class="flex items-start gap-3 text-sm text-[#3A4459]">
                        <input type="checkbox" name="consent" value="1" required class="mt-0.5 w-4 h-4 rounded border-mist accent-[#13213C]" @checked(old('consent'))>
                        <span>I represent this company, and I agree to be contacted by {{ $siteName }} by call, SMS or WhatsApp.</span>
                    </label>
                    @error('consent')<p class="text-sm text-red-600 -mt-3">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-primary w-full sm:w-auto sm:px-10">Send for approval</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
