<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Admin Desa' }} · {{ $currentTenant->name ?? 'DesaEtam' }}</title>

    {{-- Google Fonts: Sora (display) + Inter (body) + Material Symbols Outlined --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles

    {{-- Tenant primary color as CSS variable --}}
    @php
        $tenantPrimary = $currentTenant->primary_color ?? '#10b981';
    @endphp
    <style>
        :root {
            --tenant-primary: {{ $tenantPrimary }};
        }
        .admin-desa-sidebar {
            background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
        }
        .admin-desa-nav-active {
            background: linear-gradient(90deg, color-mix(in srgb, var(--tenant-primary) 15%, transparent) 0%, transparent 100%);
            border-left: 3px solid var(--tenant-primary);
            color: #fff;
        }
        .admin-desa-nav-active .material-symbols-outlined {
            color: var(--tenant-primary);
            text-shadow: 0 0 10px color-mix(in srgb, var(--tenant-primary) 50%, transparent);
        }
    </style>

    @stack('head')
</head>
<body class="min-h-screen flex" style="background-color: var(--bg-canvas);">
    {{-- ============================================================
         Admin Desa Sidebar (fixed 280px, slate gradient)
         ============================================================ --}}
    <nav class="hidden md:flex fixed left-0 top-0 h-screen admin-desa-sidebar text-white shadow-xl overflow-hidden"
         style="width: var(--sidebar-width); z-index: 50;">
        {{-- Decorative glow --}}
        <div class="absolute top-0 left-0 w-full h-32 blur-[50px] pointer-events-none"
             style="background: color-mix(in srgb, var(--tenant-primary) 10%, transparent);"></div>

        <div class="flex flex-col h-full py-6 w-full relative z-10">
            {{-- Branding: Tenant logo + name --}}
            <div class="px-6 mb-10 flex items-center gap-4 animate-fade-slide-up">
                <div class="relative">
                    @php $tenantLogo = $currentTenant->logo ?? null; @endphp
                    @if($tenantLogo)
                        <div class="w-10 h-10 rounded-xl ring-2 p-0.5 flex items-center justify-center overflow-hidden"
                             style="ring-color: color-mix(in srgb, var(--tenant-primary) 30%, transparent); background-color: #0f172a;">
                            <img src="{{ $tenantLogo }}" alt="{{ $currentTenant->name }}" class="w-full h-full object-cover rounded-lg">
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-xl ring-2 p-0.5 flex items-center justify-center"
                             style="ring-color: color-mix(in srgb, var(--tenant-primary) 30%, transparent); background-color: #0f172a;">
                            <span class="material-symbols-outlined text-[22px]"
                                  style="color: var(--tenant-primary); font-variation-settings: 'FILL' 1;">location_city</span>
                        </div>
                    @endif
                    <div class="absolute -bottom-1 -right-1 w-3 h-3 rounded-full border-2"
                         style="background-color: var(--tenant-primary); border-color: #1e293b;"></div>
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight text-white truncate max-w-[160px]"
                        style="font-family: var(--font-display);">
                        {{ $currentTenant->name ?? 'Admin Desa' }}
                    </h1>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-0.5 font-medium">
                        Admin Dashboard
                    </p>
                </div>
            </div>

            {{-- Nav sections (scrollable) --}}
            <div class="flex-1 overflow-y-auto px-4 space-y-8 pb-10">
                @php
                    $current = request()->path();
                    $isActive = fn (string $path) => str($current)->is($path) || str($current)->is($path.'/*');
                @endphp

                {{-- Dashboard --}}
                <a href="{{ route('admin.dashboard') }}"
                   class="{{ $isActive('admin') && !str($current)->contains('/') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-3 flex items-center gap-3 transition-all duration-200 animate-fade-slide-up">
                    <span class="material-symbols-outlined text-[20px]"
                          style="{{ $isActive('admin') && !str_contains($current, 'admin/') ? "font-variation-settings: 'FILL' 1;" : '' }}">dashboard</span>
                    <span class="font-medium text-sm">Dashboard</span>
                </a>

                {{-- KONTEN --}}
                <div class="animate-fade-slide-up delay-100">
                    <h3 class="px-4 text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                        Konten
                        <div class="h-px bg-slate-700 flex-1"></div>
                    </h3>
                    <div class="space-y-1">
                        <a href="{{ route('admin.news') }}"
                           class="{{ $isActive('admin/news') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/news') ? "font-variation-settings: 'FILL' 1;" : '' }}">newspaper</span>
                            <span class="font-medium text-sm">Berita</span>
                        </a>
                        <a href="{{ route('admin.gallery') }}"
                           class="{{ $isActive('admin/gallery') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/gallery') ? "font-variation-settings: 'FILL' 1;" : '' }}">photo_library</span>
                            <span class="font-medium text-sm">Galeri</span>
                        </a>
                        <a href="{{ route('admin.map') }}"
                           class="{{ $isActive('admin/map') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/map') ? "font-variation-settings: 'FILL' 1;" : '' }}">map</span>
                            <span class="font-medium text-sm">Peta</span>
                        </a>
                        <a href="{{ route('admin.facilities') }}"
                           class="{{ $isActive('admin/facilities') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/facilities') ? "font-variation-settings: 'FILL' 1;" : '' }}">location_city</span>
                            <span class="font-medium text-sm">Fasilitas</span>
                        </a>
                    </div>
                </div>

                {{-- LAYANAN --}}
                <div class="animate-fade-slide-up delay-200">
                    <h3 class="px-4 text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                        Layanan
                        <div class="h-px bg-slate-700 flex-1"></div>
                    </h3>
                    <div class="space-y-1">
                        <a href="{{ route('admin.reports') }}"
                           class="{{ $isActive('admin/reports') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/reports') ? "font-variation-settings: 'FILL' 1;" : '' }}">report</span>
                            <span class="font-medium text-sm">Laporan</span>
                        </a>
                        <a href="{{ route('admin.budget') }}"
                           class="{{ $isActive('admin/budget') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/budget') ? "font-variation-settings: 'FILL' 1;" : '' }}">account_balance</span>
                            <span class="font-medium text-sm">APBDes</span>
                        </a>
                        <a href="{{ route('admin.umkm') }}"
                           class="{{ $isActive('admin/umkm') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/umkm') ? "font-variation-settings: 'FILL' 1;" : '' }}">storefront</span>
                            <span class="font-medium text-sm">UMKM</span>
                        </a>
                        <a href="{{ route('admin.statistics') }}"
                           class="{{ $isActive('admin/statistics') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/statistics') ? "font-variation-settings: 'FILL' 1;" : '' }}">bar_chart</span>
                            <span class="font-medium text-sm">Statistik</span>
                        </a>
                    </div>
                </div>

                {{-- SISTEM --}}
                <div class="animate-fade-slide-up delay-300">
                    <h3 class="px-4 text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                        Sistem
                        <div class="h-px bg-slate-700 flex-1"></div>
                    </h3>
                    <div class="space-y-1">
                        <a href="{{ route('admin.faq') }}"
                           class="{{ $isActive('admin/faq') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/faq') ? "font-variation-settings: 'FILL' 1;" : '' }}">smart_toy</span>
                            <span class="font-medium text-sm">Chatbot</span>
                        </a>
                        <a href="{{ route('admin.branding') }}"
                           class="{{ $isActive('admin/branding') ? 'admin-desa-nav-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] transition-colors"
                                  style="{{ $isActive('admin/branding') ? "font-variation-settings: 'FILL' 1;" : '' }}">palette</span>
                            <span class="font-medium text-sm">Pengaturan</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Footer: Logout --}}
            <div class="px-6 mt-auto pt-6 border-t border-slate-700/50 animate-fade-slide-up delay-400">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl border border-slate-600 bg-slate-800/30 text-slate-300 hover:text-white hover:border-rose-500/50 hover:bg-rose-500/10 transition-all flex items-center justify-center gap-2 font-medium text-sm shadow-sm backdrop-blur-md">
                        <span class="material-symbols-outlined text-[18px]">logout</span>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </nav>

    {{-- ============================================================
         Main canvas (offset by sidebar width)
         ============================================================ --}}
    <main class="flex-1 min-h-screen relative overflow-x-hidden"
          style="margin-left: var(--sidebar-width); width: calc(100% - var(--sidebar-width)); background-color: var(--bg-canvas);">

        {{-- Floating glass top navbar --}}
        <header class="hidden md:flex fixed top-6 z-30 pointer-events-none"
                style="left: calc(var(--sidebar-width) + 24px); right: 24px;">
            <div class="glass-panel w-full rounded-3xl flex justify-between items-center px-6 py-3 pointer-events-auto">
                {{-- Breadcrumb / page identity --}}
                <div class="flex items-center gap-3 min-w-0">
                    <div class="p-2 rounded-lg shrink-0"
                         style="background: color-mix(in srgb, var(--tenant-primary) 10%, white); color: var(--tenant-primary);">
                        <span class="material-symbols-outlined text-[20px]">{{ $breadcrumbIcon ?? 'dashboard' }}</span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate"
                             style="font-family: var(--font-display);">
                            {{ $breadcrumb ?? 'Dashboard' }}
                        </div>
                        <p class="text-xs text-slate-500 truncate">{{ $subtitle ?? $currentTenant->name ?? 'Admin Desa' }}</p>
                    </div>
                </div>

                {{-- Trailing actions --}}
                <div class="flex items-center gap-3 shrink-0">
                    {{-- Tenant name badge --}}
                    <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100/60 border border-slate-200/50">
                        <span class="material-symbols-outlined text-[16px] text-slate-400">location_city</span>
                        <span class="text-xs font-medium text-slate-600 truncate max-w-[120px]">{{ $currentTenant->name ?? '' }}</span>
                    </div>

                    <div class="h-8 w-px bg-slate-200"></div>

                    {{-- Profile avatar --}}
                    <div class="relative group cursor-pointer">
                        @php
                            $user = auth()->user();
                            $initial = $user?->name ? mb_strtoupper(mb_substr($user->name, 0, 1)) : 'A';
                        @endphp
                        <div class="w-10 h-10 rounded-xl border-2 border-white shadow-sm group-hover:border-slate-200 transition-all flex items-center justify-center text-white font-bold text-sm"
                             style="background: linear-gradient(135deg, var(--tenant-primary), color-mix(in srgb, var(--tenant-primary) 70%, #000));">
                            {{ $initial }}
                        </div>
                        <div class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-white rounded-full"></div>
                    </div>

                    {{-- Logout --}}
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit"
                                class="hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-all p-2 rounded-xl cursor-pointer"
                                title="Keluar">
                            <span class="material-symbols-outlined text-[22px]">logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Page content slot --}}
        <div class="pt-28 px-4 md:px-8 pb-10 max-w-[1600px] mx-auto space-y-6">
            {{ $slot ?? '' }}

            @yield('content')
        </div>
    </main>

    @livewireScripts

    @stack('scripts')
</body>
</html>
