@php
    $siteName = $settings->site_name ?? 'Homelist';
    $compareCount = count(session('compare_list', []));
    $navLinks = [
        ['label' => 'Buy & rent', 'route' => 'properties.index', 'active' => request()->routeIs('properties.*')],
        ['label' => 'Builders & projects', 'route' => 'builders.index', 'active' => request()->routeIs('builders.*', 'projects.*')],
        ['label' => 'Compare', 'route' => 'compare', 'active' => request()->routeIs('compare'), 'badge' => $compareCount, 'xlOnly' => true],
        ['label' => 'Agents & reviews', 'route' => 'agents.index', 'active' => request()->routeIs('agents.*')],
        ['label' => 'EMI calculator', 'route' => 'pages.emi', 'active' => request()->routeIs('pages.emi'), 'xlOnly' => true],
        ['label' => 'About', 'route' => 'pages.about', 'active' => request()->routeIs('pages.about')],
        ['label' => 'Blog', 'route' => 'pages.blog', 'active' => request()->routeIs('pages.blog*'), 'mobileOnly' => true],
        ['label' => 'Contact', 'route' => 'pages.contact', 'active' => request()->routeIs('pages.contact'), 'xlOnly' => true],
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
                                500: '#3D5A8A', 600: '#13213C', 700: '#0F1A30', 800: '#0C1628', 900: '#0A1222', 950: '#060B16',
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
        :focus-visible { outline: 2px solid #13213C; outline-offset: 2px; border-radius: 6px; }
        .field { width: 100%; background: #fff; border: 1px solid #DCE2EC; border-radius: 10px; padding: .7rem .9rem; font-size: .925rem; color: #13213C; transition: border-color .15s, box-shadow .15s; }
        .field:focus { outline: none; border-color: #13213C; box-shadow: 0 0 0 3px rgba(19,33,60,.15); }
        .field-label { display: block; font-size: .8rem; font-weight: 600; color: #3A4459; margin-bottom: .35rem; }
        .btn-primary { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: #13213C; color: #fff; font-weight: 600; border-radius: 10px; padding: .75rem 1.25rem; transition: background .15s; }
        .btn-primary:hover { background: #1D2F52; }
        .btn-accent { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; background: #F2A900; color: #13213C; font-weight: 700; border-radius: 10px; padding: .75rem 1.25rem; transition: background .15s; }
        .btn-accent:hover { background: #F7B81F; }
        .btn-ghost { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border: 1px solid #DCE2EC; background: #fff; color: #13213C; font-weight: 600; border-radius: 10px; padding: .65rem 1rem; transition: border-color .15s, background .15s; }
        .btn-ghost:hover { border-color: #13213C; }
        [x-cloak] { display: none !important; }
        /* Google Translate: keep its own banner and tooltips hidden, we show our own selector */
        body { top: 0 !important; }
        body > .skiptranslate, .goog-te-banner-frame, iframe.skiptranslate, #goog-gt-tt, .goog-te-balloon-frame, .VIpgJd-ZVi9od-ORHb-OEVmcd, .VIpgJd-ZVi9od-aZ2wEe-wOHMyf { display: none !important; }
        .goog-text-highlight { background: none !important; box-shadow: none !important; }
        #google_translate_element { display: none; }
        @media (prefers-reduced-motion: reduce) { *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; } }
    </style>
    @livewireStyles
    @yield('styles')
</head>
<body class="bg-paper text-[#3A4459] antialiased font-sans flex flex-col min-h-screen">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] bg-white px-4 py-2 rounded-lg shadow">Skip to content</a>

    @php
        $langs = ['en' => 'English', 'hi' => 'हिन्दी', 'mr' => 'मराठी', 'gu' => 'ગુજરાતી', 'pa' => 'ਪੰਜਾਬੀ', 'bn' => 'বাংলা', 'ta' => 'தமிழ்', 'te' => 'తెలుగు', 'kn' => 'ಕನ್ನಡ', 'ml' => 'മലയാളം', 'ur' => 'اردو'];
        $waNumber = preg_replace('/[^0-9]/', '', $settings->contact_whatsapp ?: $settings->contact_phone ?: '');
        $telNumber = preg_replace('/[^0-9+]/', '', $settings->contact_phone ?: $settings->contact_whatsapp ?: '');
    @endphp
    {{-- Top bar: contact and language --}}
    <div class="bg-neem text-[#B8C3D6] text-[13px]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-10 flex items-center justify-between gap-4">
            <div class="flex items-center gap-5 min-w-0">
                @if($telNumber)
                    <a href="tel:{{ $telNumber }}" class="notranslate inline-flex items-center gap-1.5 text-white hover:text-amber-400 tabular whitespace-nowrap">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg>
                        {{ $settings->contact_phone ?: $settings->contact_whatsapp }}
                    </a>
                @endif
                @if($settings->contact_email)
                    <a href="mailto:{{ $settings->contact_email }}" class="notranslate hidden md:inline hover:text-white truncate">{{ $settings->contact_email }}</a>
                @endif
            </div>
            <div class="relative shrink-0" x-data="langPicker()" @click.outside="open = false" @keydown.escape.window="open = false">
                <button type="button" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="listbox"
                        class="notranslate inline-flex items-center gap-1.5 rounded-full bg-amber-500 hover:bg-amber-400 text-neem font-semibold pl-2.5 pr-2 py-1 leading-none">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/></svg>
                    <span x-text="current === 'en' ? 'Select language' : labels[current]">Select language</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </button>
                <ul x-show="open" x-cloak x-transition.opacity role="listbox" aria-label="Language"
                    class="notranslate absolute right-0 mt-2 w-44 max-h-80 overflow-auto rounded-xl bg-white shadow-xl ring-1 ring-black/5 py-1.5 z-[70] text-sm text-neem">
                    @foreach($langs as $code => $label)
                        <li>
                            <button type="button" role="option" :aria-selected="(current === '{{ $code }}').toString()" @click="choose('{{ $code }}')"
                                    class="w-full text-left px-3.5 py-2 hover:bg-paper flex items-center justify-between" :class="current === '{{ $code }}' && 'font-semibold'" lang="{{ $code }}">
                                {{ $label }}
                                <svg x-show="current === '{{ $code }}'" class="w-4 h-4 text-primary-600" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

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
                       class="{{ !empty($link['xlOnly']) ? 'hidden xl:inline-block' : '' }} whitespace-nowrap px-2.5 py-2 rounded-lg transition-colors {{ $link['active'] ? 'text-neem bg-primary-50' : 'text-[#3A4459] hover:text-neem hover:bg-paper' }}"
                       @if($link['active']) aria-current="page" @endif>
                        {{ $link['label'] }}
                        @if(!empty($link['badge']))
                            <span class="ml-1 inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-amber-500 text-neem text-[11px] font-bold tabular">{{ $link['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="hidden lg:flex items-center gap-2 text-[15px] font-medium">
                @auth
                    <a href="{{ route('dashboard') }}" class="px-3 py-2 text-[#3A4459] hover:text-neem whitespace-nowrap">My account</a>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-2 text-[#3A4459] hover:text-neem whitespace-nowrap">Log in</a>
                @endauth
                <div class="relative" x-data="{ pp: false }" @click.outside="pp = false" @keydown.escape.window="pp = false">
                    <button type="button" @click="pp = !pp" :aria-expanded="pp.toString()" aria-haspopup="true" class="btn-primary !py-2.5 !pl-4 !pr-3 whitespace-nowrap">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 11 9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg>
                        Post property
                        <span class="rounded bg-amber-500 text-neem text-[10px] font-bold px-1.5 py-0.5 leading-none">FREE</span>
                        <svg class="w-4 h-4 transition-transform" :class="pp && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="pp" x-cloak x-transition.origin.top.right class="absolute right-0 mt-2 w-80 rounded-2xl bg-white shadow-xl ring-1 ring-black/5 p-2 z-[60]">
                        <a href="{{ route('leads.property') }}" class="flex gap-3 rounded-xl p-3 hover:bg-paper">
                            <span class="shrink-0 w-10 h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m3 11 9-7 9 7v9a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1z"/></svg>
                            </span>
                            <span>
                                <span class="block font-semibold text-neem">Post your property</span>
                                <span class="block text-sm text-[#667189] font-normal">For owners, brokers and builders</span>
                            </span>
                        </a>
                        <a href="{{ route('leads.requirement') }}" class="flex gap-3 rounded-xl p-3 hover:bg-paper">
                            <span class="shrink-0 w-10 h-10 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9 2 2 4-4"/></svg>
                            </span>
                            <span>
                                <span class="block font-semibold text-neem">Post your requirement</span>
                                <span class="block text-sm text-[#667189] font-normal">Tell us what you want to buy or rent</span>
                            </span>
                        </a>
                        <a href="{{ route('builders.register') }}" class="flex gap-3 rounded-xl p-3 hover:bg-paper">
                            <span class="shrink-0 w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center" aria-hidden="true">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4M9 9h.01M15 9h.01M9 13h.01M15 13h.01"/></svg>
                            </span>
                            <span>
                                <span class="block font-semibold text-neem">Register as a builder</span>
                                <span class="block text-sm text-[#667189] font-normal">Get a page for your company and projects</span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>

            <button type="button" class="lg:hidden -mr-2 p-2 rounded-lg text-neem" @click="open = !open" :aria-expanded="open.toString()" aria-controls="mobile-nav" aria-label="Open menu">
                <svg x-show="!open" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                <svg x-show="open" x-cloak class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>

        <div id="mobile-nav" x-show="open" x-cloak x-transition.opacity class="lg:hidden border-t border-mist bg-white">
            <nav class="max-w-7xl mx-auto px-4 py-3 flex flex-col text-base font-medium" aria-label="Mobile">
                <div class="grid grid-cols-2 gap-2 pb-3 border-b border-mist/70">
                    <a href="{{ route('leads.property') }}" class="rounded-xl bg-neem text-white p-3">
                        <span class="block font-semibold">Post property <span class="rounded bg-amber-500 text-neem text-[10px] font-bold px-1 py-0.5 align-middle">FREE</span></span>
                        <span class="block text-xs text-[#B8C3D6] font-normal mt-0.5">Owners, brokers, builders</span>
                    </a>
                    <a href="{{ route('leads.requirement') }}" class="rounded-xl bg-paper border border-mist text-neem p-3">
                        <span class="block font-semibold">Post requirement</span>
                        <span class="block text-xs text-[#667189] font-normal mt-0.5">What you want to buy or rent</span>
                    </a>
                </div>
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
                    <li><a href="{{ route('leads.property') }}" class="hover:text-white">Post your property</a></li>
                    <li><a href="{{ route('leads.requirement') }}" class="hover:text-white">Post your requirement</a></li>
                    <li><a href="{{ route('compare') }}" class="hover:text-white">Compare</a></li>
                    <li><a href="{{ route('builders.index') }}" class="hover:text-white">Builders &amp; projects</a></li>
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
                            'yesterday' => 'Yesterday',
                            'month' => 'This month',
                        ] as $key => $label)
                            <div class="sm:border-l sm:first:border-l-0 border-white/10 sm:pl-8 sm:first:pl-0">
                                <dt class="text-xs text-[#B8C3D6]">{{ $label }}</dt>
                                <dd class="font-display text-2xl font-bold tabular {{ $key === 'today' ? 'text-amber-400' : 'text-white' }}">{{ number_format($visitorStats[$key] ?? 0) }}</dd>
                            </div>
                        @endforeach
                        <div class="col-span-2 sm:col-span-1 sm:border-l border-white/10 sm:pl-8">
                            <dt class="text-xs text-[#B8C3D6]">Total visitors</dt>
                            <dd class="notranslate mt-1 flex gap-0.5" aria-label="{{ number_format($visitorStats['all_time']) }} total visitors">
                                @foreach(str_split((string) $visitorStats['all_time']) as $digit)
                                    <span class="w-6 h-8 rounded-md bg-gradient-to-b from-white/15 to-white/5 ring-1 ring-white/10 text-white font-display font-bold text-lg flex items-center justify-center tabular" aria-hidden="true">{{ $digit }}</span>
                                @endforeach
                            </dd>
                        </div>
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

    {{-- Call / WhatsApp / Enquire bar (every page). Pages can pass a property via @section('enquiry_property', id). --}}
    @php
        $enqPropertyId = trim($__env->yieldContent('enquiry_property'));
        $enqProjectId = trim($__env->yieldContent('enquiry_project'));
        $enqPropertyTitle = html_entity_decode(trim($__env->yieldContent('enquiry_property_title')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $waText = $enqPropertyTitle
            ? "Hi, I'm interested in \"{$enqPropertyTitle}\" on {$siteName}: " . url()->current()
            : "Hi, I am interested in a property on {$siteName}.";
        $hideBar = request()->routeIs('login', 'register', 'password.*', 'agent.*', 'customer.*', 'dashboard', 'subscription.*');
    @endphp
    @unless($hideBar)
        <div x-data="{ open: {{ $errors->enquiry->any() ? 'true' : 'false' }} }" @open-enquiry.window="open = true" @keydown.escape.window="open = false">
            <div class="fixed z-40 inset-x-0 bottom-0 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2 sm:bottom-5">
                <div class="grid grid-cols-3 sm:flex items-stretch gap-0 sm:gap-1 bg-white border-t sm:border border-mist sm:rounded-2xl shadow-[0_-4px_20px_rgba(19,33,60,.08)] sm:shadow-[0_10px_30px_rgba(19,33,60,.18)] p-1.5">
                    @if($telNumber)
                        <a href="tel:{{ $telNumber }}" class="flex items-center justify-center gap-2 rounded-xl px-2 sm:px-5 py-3 font-semibold text-neem hover:bg-paper whitespace-nowrap">
                            <svg class="shrink-0 w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.6a1 1 0 0 1-.25 1z"/></svg>
                            Call
                        </a>
                    @endif
                    @if($waNumber)
                        <a href="https://wa.me/{{ $waNumber }}?text={{ rawurlencode($waText) }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 rounded-xl px-2 sm:px-5 py-3 font-semibold text-neem hover:bg-paper whitespace-nowrap">
                            <svg class="shrink-0 w-5 h-5 text-[#25D366]" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M.057 24l1.687-6.163a11.867 11.867 0 01-1.587-5.946C.16 5.335 5.495 0 12.05 0a11.82 11.82 0 018.413 3.488 11.82 11.82 0 013.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 01-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.82 9.82 0 001.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            WhatsApp
                        </a>
                    @endif
                    <button type="button" @click="open = true" class="flex items-center justify-center gap-2 rounded-xl px-2 sm:px-6 py-3 font-semibold bg-amber-500 whitespace-nowrap hover:bg-amber-400 text-neem">
                        <svg class="shrink-0 w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M2.4 20.4 22 12 2.4 3.6 2.4 10l14 2-14 2z"/></svg>
                        Enquire
                    </button>
                </div>
            </div>

            {{-- Quick enquiry form --}}
            <div x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="enq-title">
                <div class="absolute inset-0 bg-neem/60" @click="open = false" x-show="open" x-transition.opacity></div>
                <form action="{{ route('leads.enquiry') }}" method="POST" x-show="open" x-transition
                      class="relative w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl p-6 sm:p-7 space-y-4 shadow-2xl"
                      x-init="$watch('open', v => v && $nextTick(() => $refs.enqName.focus()))">
                    @csrf
                    <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
                    @if($enqPropertyId)<input type="hidden" name="property_id" value="{{ $enqPropertyId }}">@endif
                    @if($enqProjectId)<input type="hidden" name="project_id" value="{{ $enqProjectId }}">@endif
                    <input type="hidden" name="page" value="{{ url()->current() }}">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 id="enq-title" class="font-display text-2xl font-bold text-neem">Get a call back</h2>
                            <p class="text-sm text-[#667189] mt-1">{{ $enqPropertyTitle ? 'About: ' . $enqPropertyTitle : 'Leave your number and our team will call you.' }}</p>
                        </div>
                        <button type="button" @click="open = false" class="-mr-2 -mt-1 p-2 rounded-lg text-[#667189] hover:text-neem" aria-label="Close">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                    <div>
                        <label for="enq-name" class="field-label">Name</label>
                        <input id="enq-name" x-ref="enqName" type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="100" autocomplete="name" class="field @if($errors->enquiry->has('name')) !border-red-400 @endif">
                        @if($errors->enquiry->has('name'))<p class="text-sm text-red-600 mt-1">{{ $errors->enquiry->first('name') }}</p>@endif
                    </div>
                    @include('partials.phone-otp', ['name' => 'phone', 'id' => 'enq-phone', 'label' => 'Mobile number', 'value' => old('phone'), 'error' => $errors->enquiry->first('phone')])
                    <div>
                        <label for="enq-msg" class="field-label">Message <span class="font-normal text-[#667189]">(optional)</span></label>
                        <textarea id="enq-msg" name="message" rows="3" maxlength="1000" class="field" placeholder="{{ $enqPropertyTitle ? 'Is it still available? When can I visit?' : 'What are you looking for?' }}">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="btn-primary w-full">Request a call back</button>
                    <p class="text-xs text-[#667189] text-center">By submitting, you agree to be contacted by {{ $siteName }}.</p>
                </form>
            </div>
        </div>
        <div class="h-20 sm:h-0" aria-hidden="true"></div>
    @endunless

    {{-- Mobile number OTP field (partials/phone-otp) --}}
    <script>
        function phoneOtp(opts) {
            const norm = v => { let d = (v || '').replace(/\D/g, ''); if (d.length === 12 && d.startsWith('91')) d = d.slice(2); if (d.length === 11 && d.startsWith('0')) d = d.slice(1); return d; };
            return {
                enabled: opts.enabled, verifiedPhone: opts.verifiedPhone || '', verified: false,
                sent: false, busy: false, wait: 0, code: '', msg: '', ok: false, timer: null,
                init() {
                    this.verified = this.enabled ? (this.verifiedPhone !== '' && norm(this.$refs.phone.value) === this.verifiedPhone) : true;
                    const form = this.$el.closest('form');
                    if (form && this.enabled) {
                        // Runs before Livewire's own submit handler, so an unverified number never submits
                        form.addEventListener('submit', e => {
                            if (!this.verified) {
                                e.preventDefault(); e.stopImmediatePropagation();
                                this.ok = false; this.msg = this.sent ? 'Enter the OTP we sent to verify your number.' : 'Verify your mobile number first: tap "Send OTP".';
                                (this.sent ? this.$refs.code : this.$refs.phone)?.focus();
                            }
                        }, true);
                    }
                },
                onPhoneInput() {
                    if (!this.enabled) return;
                    const p = norm(this.$refs.phone.value);
                    this.verified = this.verifiedPhone !== '' && p === this.verifiedPhone;
                    if (this.sent && p !== this.sentTo) { this.sent = false; this.code = ''; this.msg = ''; }
                },
                async post(url, body) {
                    const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify(body) });
                    let data = {}; try { data = await res.json(); } catch (e) {}
                    if (res.status === 429) data.message = 'Too many attempts. Please wait a minute and try again.';
                    if (res.status === 419) data.message = 'This page has expired. Please refresh and try again.';
                    return { ok: res.ok && data.ok, data };
                },
                countdown(s) {
                    clearInterval(this.timer); this.wait = s || 0;
                    if (this.wait > 0) this.timer = setInterval(() => { if (--this.wait <= 0) clearInterval(this.timer); }, 1000);
                },
                async send() {
                    const p = norm(this.$refs.phone.value);
                    if (!/^[6-9]\d{9}$/.test(p)) { this.ok = false; this.msg = 'Enter a valid 10-digit mobile number.'; this.$refs.phone.focus(); return; }
                    this.busy = true; this.msg = '';
                    const { ok, data } = await this.post(@js(route('otp.send')), { phone: p });
                    this.busy = false; this.ok = ok; this.msg = data.message || (ok ? '' : 'Could not send the code. Try again.');
                    if (data.retry_after) this.countdown(data.retry_after);
                    if (data.disabled) { this.verified = true; this.verifiedPhone = p; return; }
                    if (ok) { this.sent = true; this.sentTo = p; this.code = ''; this.$nextTick(() => this.$refs.code?.focus()); }
                },
                async verify() {
                    if (this.busy || this.code.length !== 6) return;
                    this.busy = true;
                    const p = norm(this.$refs.phone.value);
                    const { ok, data } = await this.post(@js(route('otp.verify')), { phone: p, code: this.code });
                    this.busy = false; this.ok = ok; this.msg = data.message || '';
                    if (ok) { this.verified = true; this.verifiedPhone = p; this.sent = false; clearInterval(this.timer); this.wait = 0; }
                    else { this.code = ''; this.$refs.code?.focus(); }
                },
            };
        }
    </script>

    {{-- Language: Google Translate runs only once a visitor picks a language --}}
    <div id="google_translate_element"></div>
    <script>
        function langPicker() {
            const labels = @json($langs);
            const m = document.cookie.match(/(?:^|;\s*)googtrans=\/[a-z-]+\/([a-z-]+)/i);
            return {
                open: false,
                labels,
                current: m && labels[m[1]] ? m[1] : 'en',
                choose(code) {
                    const host = location.hostname;
                    const parts = host.split('.');
                    const domains = ['', host];
                    if (parts.length > 2) domains.push('.' + parts.slice(-2).join('.'));
                    if (parts.length > 1) domains.push('.' + host);
                    const expire = code === 'en' ? 'Thu, 01 Jan 1970 00:00:00 GMT' : new Date(Date.now() + 365 * 864e5).toUTCString();
                    domains.forEach(d => {
                        document.cookie = 'googtrans=' + (code === 'en' ? '' : '/en/' + code) + ';expires=' + expire + ';path=/' + (d ? ';domain=' + d : '');
                    });
                    this.open = false;
                    location.reload();
                },
            };
        }
        if (/(?:^|;\s*)googtrans=\/[a-z-]+\/(?!en\b)[a-z-]+/i.test(document.cookie)) {
            window.googleTranslateElementInit = function () {
                new google.translate.TranslateElement({ pageLanguage: 'en', includedLanguages: '{{ implode(',', array_keys($langs)) }}', autoDisplay: false }, 'google_translate_element');
            };
            const gt = document.createElement('script');
            gt.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
            gt.defer = true;
            document.head.appendChild(gt);
        }
    </script>

    @livewireScripts
    {!! \App\Providers\AppServiceProvider::livewireSubfolderFix() !!}
    @yield('scripts')
</body>
</html>
