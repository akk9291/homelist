@php
    $siteName = $settings->site_name ?? 'Homelist';
    $compareCount = count(session('compare_list', []));
    $navLinks = [
        ['label' => 'Buy & rent', 'route' => 'properties.index', 'active' => request()->routeIs('properties.*')],
        ['label' => 'Compare', 'route' => 'compare', 'active' => request()->routeIs('compare'), 'badge' => $compareCount],
        ['label' => 'Agents & reviews', 'route' => 'agents.index', 'active' => request()->routeIs('agents.*')],
        ['label' => 'EMI calculator', 'route' => 'pages.emi', 'active' => request()->routeIs('pages.emi')],
        ['label' => 'About', 'route' => 'pages.about', 'active' => request()->routeIs('pages.about')],
        ['label' => 'Blog', 'route' => 'pages.blog', 'active' => request()->routeIs('pages.blog*'), 'mobileOnly' => true],
        ['label' => 'Contact', 'route' => 'pages.contact', 'active' => request()->routeIs('pages.contact')],
    ];
@endphp
<!DOCTYPE html>
<html lang="en-IN" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $publicDisk = \Illuminate\Support\Facades\Storage::disk('public');
        $hasFavicon = $settings->site_favicon && $publicDisk->exists($settings->site_favicon);
        $hasLogo = $settings->site_logo && $publicDisk->exists($settings->site_logo);
    @endphp
    @if($hasFavicon)
        <link rel="icon" href="{{ asset('storage/' . $settings->site_favicon) }}">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
        <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}">
    @endif
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    @php
        // @section('title', ...) values arrive HTML-escaped; decode so {{ }} escapes them exactly once
        $yield = fn ($name) => html_entity_decode(trim($__env->yieldContent($name)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $metaTitle = $yield('title') ?: (!empty($title) ? $title . ' - ' . ($settings->site_name ?? 'Homelist') : ($settings->site_title ?? 'Homelist Real Estate Portal'));
        $metaDescription = $yield('meta_description') ?: ($settings->site_description ?? 'Find homes, plots, shops and offices for sale and rent with Homelist.');
        // Canonical: the clean URL, keeping ?page=N (each page of a list is its own page)
        $metaCanonical = $yield('canonical') ?: (request()->integer('page') > 1 ? url()->current() . '?page=' . request()->integer('page') : url()->current());
        // Non-public pages (account, dashboards, login) stay out of Google
        $metaRobots = $yield('robots') ?: (request()->routeIs('login', 'register', 'password.*', 'verification.*', 'dashboard', 'customer.*', 'agent.*', 'compare', 'subscription.*') ? 'noindex, follow' : 'index, follow, max-image-preview:large');
        $metaImage = $yield('og_image') ?: asset('images/og-default.jpg');
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $metaCanonical }}">
    <meta name="theme-color" content="#13213C">

    <meta property="og:site_name" content="{{ $settings->site_name ?? 'Homelist' }}">
    <meta property="og:locale" content="en_IN">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ $metaCanonical }}">
    @if($metaImage)
        <meta property="og:image" content="{{ $metaImage }}">
        <meta name="twitter:image" content="{{ $metaImage }}">
    @endif
    <meta name="twitter:card" content="{{ $metaImage ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $metaTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    @stack('head')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Hanken+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if(is_file(public_path('css/site.css')))
        {{-- Compiled Tailwind (npm run build:css): small and cacheable, much faster than the CDN --}}
        <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Hanken Grotesk"', 'system-ui', 'sans-serif'],
                            display: ['"Bricolage Grotesque"', '"Hanken Grotesk"', 'sans-serif'],
                        },
                        colors: {
                            neem: { DEFAULT: '#13213C', 900: '#0C1628', 800: '#13213C', 700: '#1D2F52' },
                            paper: '#F5F7FA',
                            mist: '#DCE2EC',
                            // "primary" (leaf green) and "amber" (marigold) are remapped so every
                            // existing page and dashboard picks up the new palette automatically.
                            primary: {
                                50: '#EEF2F8', 100: '#D9E1EE', 200: '#B3C2DB', 300: '#8AA0C4', 400: '#5E7BA8',
                                500: '#3D5A8A', 600: '#2A4470', 700: '#213659', 800: '#1A2B48', 900: '#13213C', 950: '#0A1222',
                            },
                            amber: {
                                50: '#FFF8E5', 100: '#FEEDBF', 200: '#FDDC85', 300: '#FBC94A', 400: '#F7B81F',
                                500: '#F2A900', 600: '#C98A00', 700: '#9C6A00', 800: '#704C00', 850: '#5E3F00', 900: '#4A3200', 950: '#2B1D00',
                            },
                            // Neutral greys tinted toward the brand green, used across dashboards and older pages
                            slate: {
                                50: '#F5F7FA', 100: '#EDF0F5', 150: '#E5E9F0', 200: '#DCE2EC', 300: '#C2CBD9', 400: '#98A3B5',
                                500: '#667189', 600: '#4D586E', 700: '#3A4459', 800: '#232C3F', 900: '#17203A', 950: '#0C1628',
                            // In-between shades used by the dashboards (Tailwind doesn't ship these)
                            250: '#CFD6E2', 350: '#ADB7C7', 450: '#828CA0', 650: '#444E63', 750: '#2E374B', 850: '#1B2335',
                            },
                            darkslate: '#13213C',
                        },
                    },
                },
            }
        </script>
    @endif

    <style>
        body { font-feature-settings: "ss01"; }
        h1, h2, h3, .font-display { font-family: "Bricolage Grotesque", "Hanken Grotesk", sans-serif; letter-spacing: -0.015em; }
        .tabular { font-variant-numeric: tabular-nums; }
        .partner-marquee { -webkit-mask-image: linear-gradient(90deg, transparent, #000 8%, #000 92%, transparent); mask-image: linear-gradient(90deg, transparent, #000 8%, #000 92%, transparent); }
        .partner-track { animation: partner-scroll var(--partner-speed, 30s) linear infinite; }
        .partner-marquee:hover .partner-track, .partner-marquee:focus-within .partner-track { animation-play-state: paused; }
        @@keyframes partner-scroll { from { transform: translateX(0); } to { transform: translateX(calc(-100% / 6)); } }
        @@media (prefers-reduced-motion: reduce) { .partner-track { animation: none; flex-wrap: wrap; width: auto; } .partner-track > li[aria-hidden] { display: none; } }
        :focus-visible { outline: 2px solid #2A4470; outline-offset: 2px; border-radius: 6px; }
        .field { width: 100%; background: #fff; border: 1px solid #DCE2EC; border-radius: 10px; padding: .7rem .9rem; font-size: .925rem; color: #13213C; transition: border-color .15s, box-shadow .15s; }
        .field:focus { outline: none; border-color: #2A4470; box-shadow: 0 0 0 3px rgba(42,68,112,.15); }
        .field-label { display: block; font-size: .8rem; font-weight: 600; color: #3A4459; margin-bottom: .35rem; }
        .btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: #2A4470; color: #fff; font-weight: 600; border-radius: 10px; padding: .75rem 1.25rem; transition: background .15s; }
        .btn-primary:hover { background: #213659; }
        .btn-accent { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: #F2A900; color: #13213C; font-weight: 700; border-radius: 10px; padding: .75rem 1.25rem; transition: background .15s; }
        .btn-accent:hover { background: #F7B81F; }
        .btn-ghost { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border: 1px solid #DCE2EC; background: #fff; color: #13213C; font-weight: 600; border-radius: 10px; padding: .65rem 1rem; transition: border-color .15s, background .15s; }
        .btn-ghost:hover { border-color: #2A4470; }
        [x-cloak] { display: none !important; }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; } }
    </style>
    @livewireStyles
    @yield('styles')
</head>
<body class="bg-paper text-[#3A4459] antialiased font-sans flex flex-col min-h-screen">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] bg-white px-4 py-2 rounded-lg shadow">Skip to content</a>

    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur border-b border-mist" x-data="{ open: false }" @keydown.escape.window="open = false">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 lg:h-[72px] flex items-center justify-between gap-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0" aria-label="{{ $siteName }} home">
                {{-- Logo uploaded in Site Settings wins; otherwise the green/yellow brand logo --}}
                <img src="{{ $hasLogo ? asset('storage/' . $settings->site_logo) : asset('images/logo.png') }}"
                     alt="{{ $siteName }}" width="165" height="56" class="h-11 lg:h-14 w-auto">
            </a>

            <nav class="hidden lg:flex items-center gap-0.5 text-[15px] font-medium" aria-label="Main">
                @foreach($navLinks as $link)
                    @continue(!empty($link['mobileOnly']))
                    <a href="{{ route($link['route']) }}"
                       class="whitespace-nowrap px-2.5 py-2 rounded-lg transition-colors {{ $link['active'] ? 'text-neem bg-primary-50' : 'text-[#3A4459] hover:text-neem hover:bg-paper' }}"
                       @if($link['active']) aria-current="page" @endif>
                        {{ $link['label'] }}
                        @if(!empty($link['badge']))
                            <span class="ml-1 inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-amber-500 text-neem text-[11px] font-bold tabular">{{ $link['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="hidden lg:flex items-center gap-2 text-[15px] font-medium">
                @if($settings->contact_phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->contact_phone) }}" class="hidden xl:inline whitespace-nowrap px-3 py-2 text-[#3A4459] hover:text-neem tabular">{{ $settings->contact_phone }}</a>
                @endif
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-ghost">My account</a>
                    <a href="{{ route('logout') }}" class="px-3 py-2 text-[#667189] hover:text-red-600">Log out</a>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-[#3A4459] hover:text-neem">Log in</a>
                    <a href="{{ route('register', ['role' => 'agent']) }}" class="btn-primary !py-2.5">List a property</a>
                @endauth
            </div>

            <button type="button" class="lg:hidden -mr-2 p-2 rounded-lg text-neem" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav" aria-label="Open menu">
                <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div id="mobile-nav" x-show="open" x-cloak x-transition.opacity class="lg:hidden border-t border-mist bg-white">
            <nav class="max-w-7xl mx-auto px-4 py-3 flex flex-col text-base font-medium" aria-label="Mobile">
                @foreach($navLinks as $link)
                    <a href="{{ route($link['route']) }}" class="py-3 border-b border-mist/70 flex justify-between {{ $link['active'] ? 'text-primary-600' : 'text-neem' }}">
                        {{ $link['label'] }}
                        @if(!empty($link['badge']))<span class="text-sm text-[#667189] tabular">{{ $link['badge'] }} selected</span>@endif
                    </a>
                @endforeach
                <div class="grid grid-cols-2 gap-3 pt-4 pb-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-primary">My account</a>
                        <a href="{{ route('logout') }}" class="btn-ghost">Log out</a>
                    @else
                        <a href="{{ route('login') }}" class="btn-ghost">Log in</a>
                        <a href="{{ route('register') }}" class="btn-primary">Sign up</a>
                    @endauth
                </div>
            </nav>
        </div>
    </header>

    <main id="main" class="flex-grow">
        {{-- Dashboards show their own messages; avoid printing them twice --}}
        @if(!request()->routeIs('agent.*', 'customer.*') && (session('success') || session('error') || session('message') || (isset($errors) && $errors->any())))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-5 space-y-3" role="status" aria-live="polite">
                @foreach(['success' => session('success') ?: session('message'), 'error' => session('error')] as $kind => $msg)
                    @if($msg)
                        <div x-data="{ show: true }" x-show="show"
                             class="{{ $kind === 'success' ? 'bg-primary-50 border-primary-200 text-primary-800' : 'bg-red-50 border-red-200 text-red-800' }} border rounded-xl px-4 py-3 flex items-start justify-between gap-4">
                            <p class="font-medium">{{ $msg }}</p>
                            <button type="button" @click="show = false" class="shrink-0 opacity-60 hover:opacity-100" aria-label="Dismiss">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                            </button>
                        </div>
                    @endif
                @endforeach
                @if(isset($errors) && $errors->any() && !request()->routeIs('login', 'register', 'password.*'))
                    <div class="bg-red-50 border border-red-200 text-red-800 rounded-xl px-4 py-3">
                        <p class="font-semibold">Your message wasn't sent. Please fix:</p>
                        <ul class="list-disc pl-5 mt-1 text-sm">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        @yield('content')
        @isset($slot)
            {{ $slot }}
        @endisset
    </main>

    <footer class="bg-neem text-[#B8C3D6] mt-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-10 grid grid-cols-2 md:grid-cols-12 gap-10">
            <div class="col-span-2 md:col-span-5 space-y-5">
                <a href="{{ route('home') }}" class="inline-block" aria-label="{{ $siteName }} home">
                    <img src="{{ asset('images/logo-light.png') }}" alt="{{ $siteName }}" width="165" height="56" class="h-14 w-auto" loading="lazy">
                </a>
                <p class="max-w-sm leading-relaxed">
                    {{ $settings->footer_text ?? ($settings->site_description ?? 'Homes, plots and commercial property across Madhya Pradesh and Maharashtra.') }}
                </p>
                @php
                    $socials = array_filter([
                        'Facebook' => $settings->social_facebook,
                        'X' => $settings->social_twitter,
                        'Instagram' => $settings->social_instagram,
                        'YouTube' => $settings->social_youtube,
                        'LinkedIn' => $settings->social_linkedin,
                    ]);
                @endphp
                @if($socials)
                    <ul class="flex flex-wrap gap-x-5 gap-y-2 text-sm font-medium">
                        @foreach($socials as $label => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="text-white hover:text-amber-400">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="md:col-span-2">
                <h2 class="text-white font-semibold text-base mb-4">Explore</h2>
                <ul class="space-y-2.5">
                    <li><a href="{{ route('properties.index') }}" class="hover:text-white">All properties</a></li>
                    <li><a href="{{ route('compare') }}" class="hover:text-white">Compare</a></li>
                    <li><a href="{{ route('agents.index') }}" class="hover:text-white">Agents &amp; reviews</a></li>
                    <li><a href="{{ route('pages.emi') }}" class="hover:text-white">EMI calculator</a></li>
                    <li><a href="{{ route('pages.about') }}" class="hover:text-white">About us</a></li>
                    <li><a href="{{ route('pages.blog') }}" class="hover:text-white">Blog</a></li>
                    <li><a href="{{ route('pages.contact') }}" class="hover:text-white">Contact</a></li>
                </ul>
            </div>

            <div class="md:col-span-2">
                <h2 class="text-white font-semibold text-base mb-4">Cities</h2>
                <ul class="space-y-2.5">
                    @forelse($footerCities ?? [] as $city)
                        <li><a href="{{ \App\Support\SeoUrl::listing($city->id) }}" class="hover:text-white">Property in {{ $city->name }}</a></li>
                    @empty
                        <li><a href="{{ route('properties.index') }}" class="hover:text-white">All locations</a></li>
                    @endforelse
                </ul>
            </div>

            <div class="col-span-2 md:col-span-3">
                <h2 class="text-white font-semibold text-base mb-4">Talk to us</h2>
                <ul class="space-y-3">
                    @if($settings->contact_phone)
                        <li><a href="tel:{{ preg_replace('/[^0-9+]/', '', $settings->contact_phone) }}" class="text-white hover:text-amber-400 font-medium tabular">{{ $settings->contact_phone }}</a></li>
                    @endif
                    @if($settings->contact_whatsapp)
                        <li><a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $settings->contact_whatsapp) }}" target="_blank" rel="noopener" class="hover:text-white">WhatsApp us</a></li>
                    @endif
                    @if($settings->contact_email)
                        <li><a href="mailto:{{ $settings->contact_email }}" class="hover:text-white break-all">{{ $settings->contact_email }}</a></li>
                    @endif
                    @if($settings->contact_address)
                        <li class="leading-relaxed">{{ $settings->contact_address }}</li>
                    @endif
                    <li class="text-sm">Mon–Sat, 9:00 am – 9:00 pm</li>
                </ul>
            </div>
        </div>
        @if(!empty($visitorStats))
            {{-- Visitor counter: unique people (not page hits), India time --}}
            <div class="border-t border-white/10">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col lg:flex-row lg:items-center gap-5 lg:gap-10">
                    <p class="flex items-center gap-2.5 text-white font-semibold shrink-0">
                        <span class="relative flex h-2.5 w-2.5" aria-hidden="true">
                            <span class="motion-safe:animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-500"></span>
                        </span>
                        <span><span class="tabular">{{ number_format(max(1, $visitorStats['online'])) }}</span> {{ max(1, $visitorStats['online']) === 1 ? 'person' : 'people' }} browsing now</span>
                    </p>
                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-8 gap-y-4 lg:ml-auto">
                        @foreach([
                            'today' => 'Visitors today',
                            'week' => 'This week',
                            'month' => 'This month',
                            'all_time' => 'All time',
                        ] as $key => $label)
                            <div class="sm:border-l sm:first:border-l-0 border-white/10 sm:pl-8 sm:first:pl-0">
                                <dt class="text-xs text-[#B8C3D6]">{{ $label }}</dt>
                                <dd class="font-display text-2xl font-bold tabular {{ $key === 'today' ? 'text-amber-400' : 'text-white' }}">{{ number_format($visitorStats[$key]) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        @endif
        <div class="border-t border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row gap-3 justify-between text-sm">
                <p>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.
                    <a href="{{ route('pages.privacy') }}" class="ml-3 hover:text-white">Privacy policy</a>
                    <a href="{{ route('pages.terms') }}" class="ml-3 hover:text-white">Terms</a>
                </p>
                <p>Unique visitors, counted once per day</p>
            </div>
        </div>
    </footer>

    @if($settings->contact_whatsapp)
        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $settings->contact_whatsapp) }}?text={{ urlencode('Hello, I found you on ' . $siteName . ' and have a question about a property.') }}"
           target="_blank" rel="noopener"
           class="fixed bottom-5 right-5 z-40 bg-[#25D366] hover:bg-[#1FBE5B] text-white h-14 w-14 rounded-full shadow-lg flex items-center justify-center transition-colors"
           aria-label="Chat with us on WhatsApp">
            <svg class="w-7 h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 018.413 3.488 11.82 11.82 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
        </a>
    @endif

    @livewireScripts
    @yield('scripts')
</body>
</html>
