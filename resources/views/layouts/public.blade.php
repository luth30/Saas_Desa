<!DOCTYPE html>
<html lang="id" style="scroll-behavior: smooth;">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $tenant = currentTenant();
        $primaryColor = $tenant?->primary_color ?? '#10b981';
        $secondaryColor = $tenant?->secondary_color ?? '#059669';
        $tenantName = $tenant?->name ?? 'Desa';
        $tenantLogo = $tenant?->logo ?? null;
        $navbarConfig = $tenant?->navbar_config ?? null;

        // Default navigation links when no navbar_config is set
        $defaultLinks = [
            ['label' => 'Beranda', 'url' => '/'],
            ['label' => 'Berita', 'url' => '/berita'],
            ['label' => 'Peta', 'url' => '/peta'],
            ['label' => 'Laporan', 'url' => '/laporan'],
            ['label' => 'UMKM', 'url' => '/umkm'],
            ['label' => 'APBDes', 'url' => '/apbdes'],
        ];

        // Use navbar_config if set, otherwise defaults. Max 10 links.
        $navLinks = $navbarConfig ? array_slice($navbarConfig, 0, 10) : $defaultLinks;
    @endphp

    <title>{{ $title ?? $tenantName }}</title>

    {{-- Google Fonts: Sora (headings) + Inter (body) with preload for performance --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap"></noscript>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap"></noscript>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- LeafletJS CSS for maps (preloaded for performance) --}}
    <link rel="preload" as="style" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" /></noscript>

    @livewireStyles

    <style>
        :root {
            --primary-color: {{ $primaryColor }};
            --secondary-color: {{ $secondaryColor }};
            --gradient-primary: linear-gradient(135deg, {{ $primaryColor }}, {{ $secondaryColor }});
            --gradient-hero-overlay: linear-gradient(to top, rgba(0, 0, 0, 0.7) 0%, rgba(0, 0, 0, 0.2) 50%, transparent 100%);
            --gradient-section: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            --gradient-dark: linear-gradient(180deg, #111827 0%, #1f2937 100%);
            --glass-bg-light: rgba(255, 255, 255, 0.8);
            --glass-bg-medium: rgba(255, 255, 255, 0.9);
            --glass-border: rgba(255, 255, 255, 0.2);
            --glass-border-light: rgba(255, 255, 255, 0.3);
        }
        .public-nav-link {
            color: #374151;
            transition: color 0.2s ease;
        }
        .public-nav-link:hover {
            color: var(--primary-color);
        }
        .public-btn-primary {
            background-color: var(--primary-color);
            color: #fff;
        }
        .public-btn-primary:hover {
            background-color: var(--secondary-color);
        }
        .public-footer {
            background-color: #111827;
        }
    </style>

    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white font-sans antialiased">
    {{-- ============================================================
         Responsive Navbar (Fixed + Glassmorphism + Scroll Shadow)
         Requirements: 2.1, 2.2, 2.3, 2.4, 2.5, 2.6, 15.2, 15.4
         ============================================================ --}}
    <nav class="fixed top-0 left-0 right-0 z-50 bg-white/90 backdrop-blur-lg border-b border-white/20 transition-shadow duration-300"
         x-data="{ mobileOpen: false, scrolled: false }"
         x-init="window.addEventListener('scroll', () => { scrolled = window.scrollY > 50 })"
         x-bind:class="scrolled ? 'shadow-lg shadow-black/5' : ''">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                {{-- Logo / Tenant Name (Req 2.2, 15.2) --}}
                <a href="/" class="flex items-center gap-3 shrink-0">
                    @if($tenantLogo)
                        <img src="{{ $tenantLogo }}" alt="{{ $tenantName }}" loading="eager" class="h-9 w-auto object-contain">
                    @else
                        <span class="text-xl font-bold tracking-tight font-['Sora']" style="color: var(--primary-color);">
                            {{ $tenantName }}
                        </span>
                    @endif
                </a>

                {{-- Desktop Navigation Links (Req 2.3, 15.4) --}}
                <div class="hidden md:flex items-center gap-1">
                    @foreach($navLinks as $link)
                        @php
                            $label = mb_substr($link['label'] ?? '', 0, 50);
                            $url = $link['url'] ?? '#';
                        @endphp
                        <a href="{{ $url }}"
                           class="public-nav-link px-3 py-2 rounded-lg text-sm font-medium hover:bg-gray-50/80 transition-colors duration-200">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                {{-- Desktop Auth Actions (Req 2.5) --}}
                <div class="hidden md:flex items-center gap-3">
                    @auth
                        <span class="text-sm text-gray-600 font-medium">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('warga.logout') }}">
                            @csrf
                            <button type="submit"
                                    class="text-sm font-medium text-gray-500 hover:text-gray-700 transition-colors duration-200">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}"
                           class="public-btn-primary px-4 py-2 rounded-xl text-sm font-semibold shadow-sm hover:shadow-md transition-all duration-200">
                            Masuk
                        </a>
                        @if(Route::has('warga.register'))
                            <a href="{{ route('warga.register') }}"
                               class="px-4 py-2 rounded-xl text-sm font-semibold border border-gray-200 text-gray-700 hover:bg-gray-50 hover:border-gray-300 transition-all duration-200">
                                Daftar
                            </a>
                        @endif
                    @endauth
                </div>

                {{-- Mobile Menu Button (Req 2.4) --}}
                <button type="button"
                        class="md:hidden p-2.5 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg text-gray-500 hover:bg-gray-100/80 transition-colors duration-200"
                        x-on:click="mobileOpen = !mobileOpen"
                        aria-label="Toggle navigation menu"
                        aria-expanded="false"
                        x-bind:aria-expanded="mobileOpen.toString()">
                    <span class="material-symbols-outlined text-[24px]" x-show="!mobileOpen">menu</span>
                    <span class="material-symbols-outlined text-[24px]" x-show="mobileOpen" x-cloak>close</span>
                </button>
            </div>
        </div>

        {{-- Mobile Navigation Menu (Req 2.4) - Slide-down transition --}}
        <div class="md:hidden border-t border-gray-100/80 bg-white/95 backdrop-blur-lg"
             x-show="mobileOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 max-h-0"
             x-transition:enter-end="opacity-100 max-h-screen"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 max-h-screen"
             x-transition:leave-end="opacity-0 max-h-0"
             x-cloak>
            <div class="px-4 py-3 space-y-1">
                @foreach($navLinks as $link)
                    @php
                        $label = mb_substr($link['label'] ?? '', 0, 50);
                        $url = $link['url'] ?? '#';
                    @endphp
                    <a href="{{ $url }}"
                       class="block px-3 py-3 min-h-[44px] rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50/80 hover:text-gray-900 transition-colors duration-200 flex items-center">
                        {{ $label }}
                    </a>
                @endforeach

                {{-- Mobile Auth Section (Req 2.5) --}}
                <div class="pt-3 mt-2 border-t border-gray-100">
                    @auth
                        <div class="flex items-center justify-between px-3 py-2.5">
                            <span class="text-sm font-medium text-gray-700">{{ auth()->user()->name }}</span>
                            <form method="POST" action="{{ route('warga.logout') }}">
                                @csrf
                                <button type="submit"
                                        class="text-sm font-medium text-gray-500 hover:text-gray-700 transition-colors duration-200">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="space-y-2 px-3">
                            <a href="{{ route('login') }}"
                               class="block py-3 min-h-[44px] rounded-xl text-sm font-semibold text-white text-center shadow-sm hover:shadow-md transition-all duration-200"
                               style="background-color: var(--primary-color);">
                                Masuk
                            </a>
                            @if(Route::has('warga.register'))
                                <a href="{{ route('warga.register') }}"
                                   class="block py-3 min-h-[44px] rounded-xl text-sm font-semibold text-center border border-gray-200 text-gray-700 hover:bg-gray-50 transition-all duration-200">
                                    Daftar
                                </a>
                            @endif
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- Spacer to offset fixed navbar height --}}
    <div class="h-16"></div>

    {{-- ============================================================
         Main Content Area
         ============================================================ --}}
    <main class="flex-1">
        {{ $slot ?? '' }}

        @yield('content')
    </main>

    {{-- ============================================================
         Footer
         ============================================================ --}}
    @php
        $footerLinks = array_slice($navLinks, 0, 6);
        $socialMedia = $tenant?->social_media ?? [];
        $footerLat = $tenant?->latitude ?? null;
        $footerLng = $tenant?->longitude ?? null;
    @endphp

    <footer class="public-footer text-gray-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">

                {{-- Column 1: Tenant Info & Contact --}}
                <div class="sm:col-span-2 lg:col-span-1">
                    @if($tenantLogo)
                        <img src="{{ $tenantLogo }}" alt="{{ $tenantName }}" loading="lazy" class="h-10 w-auto object-contain mb-4 brightness-0 invert opacity-80">
                    @else
                        <h3 class="text-lg font-bold text-white mb-4 font-[Sora]">{{ $tenantName }}</h3>
                    @endif

                    <div class="space-y-3 mt-4">
                        @if($tenant?->phone)
                            <a href="tel:{{ $tenant->phone }}" class="flex items-center gap-3 text-sm text-gray-400 hover:text-white transition-colors group">
                                <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-gray-800 group-hover:bg-gray-700 transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">phone</span>
                                </span>
                                <span>{{ $tenant->phone }}</span>
                            </a>
                        @endif

                        @if($tenant?->email)
                            <a href="mailto:{{ $tenant->email }}" class="flex items-center gap-3 text-sm text-gray-400 hover:text-white transition-colors group">
                                <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-gray-800 group-hover:bg-gray-700 transition-colors">
                                    <span class="material-symbols-outlined text-[18px]">mail</span>
                                </span>
                                <span>{{ $tenant->email }}</span>
                            </a>
                        @endif

                        @if($tenant?->address)
                            <div class="flex items-start gap-3 text-sm text-gray-400">
                                <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-gray-800 shrink-0 mt-0.5">
                                    <span class="material-symbols-outlined text-[18px]">location_on</span>
                                </span>
                                <span>{{ $tenant->address }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Column 2: Quick Navigation Links --}}
                <div>
                    <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 font-[Sora]">Navigasi</h4>
                    <ul class="space-y-2.5">
                        @foreach($footerLinks as $link)
                            @php
                                $label = mb_substr($link['label'] ?? '', 0, 50);
                                $url = $link['url'] ?? '#';
                            @endphp
                            <li>
                                <a href="{{ $url }}" class="text-sm text-gray-400 hover:text-white transition-colors inline-flex items-center gap-1.5 min-h-[44px] sm:min-h-0 py-2 sm:py-0">
                                    <span class="material-symbols-outlined text-[14px] opacity-50">chevron_right</span>
                                    {{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                {{-- Column 3: Administrative Region --}}
                <div>
                    <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 font-[Sora]">Wilayah</h4>
                    @if($tenant?->kecamatan || $tenant?->kabupaten || $tenant?->provinsi)
                        <div class="space-y-2.5 text-sm text-gray-400">
                            @if($tenant->kecamatan)
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px] opacity-60">subdirectory_arrow_right</span>
                                    <span>Kec. {{ $tenant->kecamatan }}</span>
                                </div>
                            @endif
                            @if($tenant->kabupaten)
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px] opacity-60">location_city</span>
                                    <span>{{ $tenant->kabupaten }}</span>
                                </div>
                            @endif
                            @if($tenant->provinsi)
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-[16px] opacity-60">map</span>
                                    <span>{{ $tenant->provinsi }}</span>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Social Media Links --}}
                    @if(!empty($socialMedia) && is_array($socialMedia))
                        <div class="mt-6">
                            <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-3 font-[Sora]">Ikuti Kami</h4>
                            <div class="flex items-center gap-2 flex-wrap">
                                @foreach($socialMedia as $social)
                                    @php
                                        $platform = strtolower($social['platform'] ?? '');
                                        $socialUrl = $social['url'] ?? '#';
                                        $socialIcon = match($platform) {
                                            'facebook' => 'M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z',
                                            'instagram' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z',
                                            'twitter', 'x' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z',
                                            'youtube' => 'M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z',
                                            'tiktok' => 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z',
                                            default => 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z',
                                        };
                                    @endphp
                                    <a href="{{ $socialUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="flex items-center justify-center w-11 h-11 sm:w-9 sm:h-9 rounded-lg bg-gray-800 hover:bg-gray-700 transition-colors group"
                                       aria-label="{{ ucfirst($platform) }}">
                                        <svg class="w-4 h-4 fill-gray-400 group-hover:fill-white transition-colors" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                            <path d="{{ $socialIcon }}"/>
                                        </svg>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Column 4: Mini Map --}}
                <div>
                    <h4 class="text-sm font-semibold text-white uppercase tracking-wider mb-4 font-[Sora]">Lokasi</h4>
                    @if($footerLat && $footerLng)
                        <div class="rounded-xl overflow-hidden border border-gray-700 h-40 lg:h-48"
                             id="footer-mini-map"
                             x-data="{
                                 map: null,
                                 init() {
                                     if (typeof L === 'undefined') return;
                                     this.map = L.map(this.$el, {
                                         center: [{{ $footerLat }}, {{ $footerLng }}],
                                         zoom: 14,
                                         zoomControl: false,
                                         attributionControl: false,
                                         dragging: false,
                                         scrollWheelZoom: false,
                                         doubleClickZoom: false,
                                         touchZoom: false
                                     });
                                     L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                                         maxZoom: 19
                                     }).addTo(this.map);
                                     L.marker([{{ $footerLat }}, {{ $footerLng }}]).addTo(this.map);
                                 }
                             }">
                        </div>
                        <a href="https://www.google.com/maps?q={{ $footerLat }},{{ $footerLng }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 mt-3 text-xs text-gray-400 hover:text-white transition-colors">
                            <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                            Buka di Google Maps
                        </a>
                    @else
                        <div class="rounded-xl bg-gray-800 h-40 lg:h-48 flex items-center justify-center">
                            <div class="text-center text-gray-500">
                                <span class="material-symbols-outlined text-[32px] mb-1">map</span>
                                <p class="text-xs">Lokasi belum tersedia</p>
                            </div>
                        </div>
                    @endif
                </div>

            </div>

            {{-- Bottom bar --}}
            <div class="mt-10 pt-8 border-t border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p class="text-xs text-gray-500 text-center sm:text-left">
                    &copy; {{ date('Y') }} {{ $tenantName }}. Didukung oleh
                    <span class="font-medium text-gray-400">DesaEtam</span>
                </p>
                <div class="flex items-center gap-4">
                    <a href="/login" class="text-xs text-gray-500 hover:text-gray-300 transition-colors">Admin</a>
                </div>
            </div>
        </div>
    </footer>

    {{-- Chatbot Widget (visible on all public pages) --}}
    @livewire('public.chatbot-widget')

    {{-- LeafletJS library (deferred - non-critical) --}}
    <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    @livewireScripts

    @stack('scripts')
</body>
</html>
