<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Super Admin' }} · DesaEtam</title>

    {{-- Google Fonts: Sora (display) + Inter (body) + Material Symbols Outlined --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles

    @stack('head')
</head>
<body class="min-h-screen flex" style="background-color: var(--bg-canvas);">
    {{-- ============================================================
         Premium Sidebar (fixed 280px, dark gradient)
         ============================================================ --}}
    <nav class="hidden md:flex fixed left-0 top-0 h-screen sidebar-gradient text-white shadow-xl overflow-hidden"
         style="width: var(--sidebar-width); z-index: 50;">
        {{-- Decorative glow --}}
        <div class="absolute top-0 left-0 w-full h-32 bg-emerald-500/10 blur-[50px] pointer-events-none"></div>

        <div class="flex flex-col h-full py-6 w-full relative z-10">
            {{-- Branding --}}
            <div class="px-6 mb-10 flex items-center gap-4 animate-fade-slide-up">
                <div class="relative">
                    <div class="w-10 h-10 rounded-xl ring-2 ring-emerald-500/30 p-0.5 flex items-center justify-center"
                         style="background-color: var(--bg-sidebar-to);">
                        <span class="material-symbols-outlined text-emerald-400 text-[22px]"
                              style="font-variation-settings: 'FILL' 1;">hub</span>
                    </div>
                    <div class="absolute -bottom-1 -right-1 w-3 h-3 rounded-full border-2"
                         style="background-color: var(--accent-primary); border-color: var(--bg-sidebar-from); box-shadow: var(--shadow-glow);"></div>
                </div>
                <div>
                    <h1 class="text-xl font-bold tracking-tight logo-glow text-white"
                        style="font-family: var(--font-display);">
                        Desa<span style="color: var(--accent-soft);">Etam</span>
                    </h1>
                    <p class="text-[10px] uppercase tracking-widest text-slate-400 mt-0.5 font-medium">
                        SaaS Super Admin
                    </p>
                </div>
            </div>

            {{-- Nav sections (scrollable) --}}
            <div class="flex-1 overflow-y-auto px-4 space-y-8 pb-10">
                {{-- Dashboard primary --}}
                @php
                    $current = request()->path();
                    $isActive = fn (string $path) => str($current)->is($path) || str($current)->is($path.'/*');
                @endphp

                <a href="{{ url('/super-admin') }}"
                   class="{{ $isActive('super-admin') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-3 flex items-center gap-3 transition-all duration-200 animate-fade-slide-up">
                    <span class="material-symbols-outlined text-[20px]"
                          style="{{ $isActive('super-admin') ? "font-variation-settings: 'FILL' 1;" : '' }}">dashboard</span>
                    <span class="font-medium text-sm">Dashboard</span>
                </a>

                {{-- MANAGEMENT --}}
                <div class="animate-fade-slide-up delay-100">
                    <h3 class="px-4 text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                        Management
                        <div class="h-px bg-slate-800 flex-1"></div>
                    </h3>
                    <div class="space-y-1">
                        <a href="{{ route('super-admin.tenants.index') }}"
                           class="{{ $isActive('super-admin/tenants') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/tenants') ? "font-variation-settings: 'FILL' 1;" : '' }}">storefront</span>
                            <span class="font-medium text-sm">Tenant Desa</span>
                        </a>
                        <a href="{{ route('super-admin.domains') }}"
                           class="{{ $isActive('super-admin/domains') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/domains') ? "font-variation-settings: 'FILL' 1;" : '' }}">language</span>
                            <span class="font-medium text-sm">Manajemen Domain</span>
                        </a>
                        <a href="{{ route('super-admin.subscriptions') }}"
                           class="{{ $isActive('super-admin/subscriptions') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/subscriptions') ? "font-variation-settings: 'FILL' 1;" : '' }}">payments</span>
                            <span class="font-medium text-sm">Langganan</span>
                        </a>
                    </div>
                </div>

                {{-- PLATFORM --}}
                <div class="animate-fade-slide-up delay-200">
                    <h3 class="px-4 text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                        Platform
                        <div class="h-px bg-slate-800 flex-1"></div>
                    </h3>
                    <div class="space-y-1">
                        <a href="{{ route('super-admin.analytics') }}"
                           class="{{ $isActive('super-admin/analytics') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/analytics') ? "font-variation-settings: 'FILL' 1;" : '' }}">analytics</span>
                            <span class="font-medium text-sm">Analitik</span>
                        </a>
                        <a href="{{ route('super-admin.users') }}"
                           class="{{ $isActive('super-admin/users') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/users') ? "font-variation-settings: 'FILL' 1;" : '' }}">group</span>
                            <span class="font-medium text-sm">Manajemen User</span>
                        </a>
                        <a href="{{ route('super-admin.features') }}"
                           class="{{ $isActive('super-admin/features') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/features') ? "font-variation-settings: 'FILL' 1;" : '' }}">extension</span>
                            <span class="font-medium text-sm">Manajemen Fitur</span>
                        </a>
                        <a href="{{ route('super-admin.storage') }}"
                           class="{{ $isActive('super-admin/storage') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/storage') ? "font-variation-settings: 'FILL' 1;" : '' }}">storage</span>
                            <span class="font-medium text-sm">Monitoring Storage</span>
                        </a>
                    </div>
                </div>

                {{-- SYSTEM --}}
                <div class="animate-fade-slide-up delay-300">
                    <h3 class="px-4 text-[10px] font-semibold text-slate-500 uppercase tracking-widest mb-3 flex items-center gap-2">
                        System
                        <div class="h-px bg-slate-800 flex-1"></div>
                    </h3>
                    <div class="space-y-1">
                        <a href="{{ route('super-admin.broadcasts') }}"
                           class="{{ $isActive('super-admin/broadcasts') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/broadcasts') ? "font-variation-settings: 'FILL' 1;" : '' }}">campaign</span>
                            <span class="font-medium text-sm">Siaran Pengumuman</span>
                        </a>
                        <a href="{{ route('super-admin.logs') }}"
                           class="{{ $isActive('super-admin/logs') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/logs') ? "font-variation-settings: 'FILL' 1;" : '' }}">terminal</span>
                            <span class="font-medium text-sm">Log Sistem</span>
                        </a>
                        <a href="{{ route('super-admin.backup-security') }}"
                           class="{{ $isActive('super-admin/backup-security') ? 'nav-item-active' : 'text-slate-400 hover:text-white hover:bg-white/5' }} rounded-lg px-4 py-2 flex items-center gap-3 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors"
                                  style="{{ $isActive('super-admin/backup-security') ? "font-variation-settings: 'FILL' 1;" : '' }}">security</span>
                            <span class="font-medium text-sm">Backup &amp; Keamanan</span>
                        </a>
                        <a href="#" class="text-slate-400 hover:text-white rounded-lg px-4 py-2 flex items-center gap-3 hover:bg-white/5 transition-colors group">
                            <span class="material-symbols-outlined text-[20px] group-hover:text-emerald-400 transition-colors">settings</span>
                            <span class="font-medium text-sm">Pengaturan</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Footer support button --}}
            <div class="px-6 mt-auto pt-6 border-t border-slate-800/50 animate-fade-slide-up delay-400">
                <button type="button"
                        class="w-full py-2.5 px-4 rounded-xl border border-slate-700 bg-slate-800/30 text-slate-300 hover:text-white hover:border-emerald-500/50 hover:bg-emerald-500/10 transition-all flex items-center justify-center gap-2 font-medium text-sm shadow-sm backdrop-blur-md">
                    <span class="material-symbols-outlined text-[18px]">support_agent</span>
                    Portal Bantuan
                </button>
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
                    <div class="p-2 bg-emerald-50 rounded-lg text-emerald-600 shrink-0">
                        <span class="material-symbols-outlined text-[20px]">{{ $breadcrumbIcon ?? 'dashboard' }}</span>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate"
                             style="font-family: var(--font-display);">
                            {{ $breadcrumb ?? 'Dashboard' }}
                        </div>
                        <p class="text-xs text-slate-500 truncate">{{ $subtitle ?? 'Konsol Super Admin DesaEtam' }}</p>
                    </div>
                </div>

                {{-- Search (⌘K) --}}
                <div class="flex-1 max-w-md mx-8 relative hidden lg:block">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-[20px]">search</span>
                    <input type="text"
                           placeholder="Cari tenant, domain, atau fitur..."
                           class="w-full pl-10 pr-16 py-2.5 rounded-xl bg-slate-100/60 border border-transparent focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:bg-white outline-none transition-all text-sm placeholder:text-slate-400 font-medium">
                    <div class="absolute right-3 top-1/2 -translate-y-1/2 flex gap-1 pointer-events-none">
                        <kbd class="hidden sm:inline-block border border-slate-200 rounded px-1.5 text-[10px] font-semibold text-slate-400">⌘</kbd>
                        <kbd class="hidden sm:inline-block border border-slate-200 rounded px-1.5 text-[10px] font-semibold text-slate-400">K</kbd>
                    </div>
                </div>

                {{-- Trailing actions --}}
                <div class="flex items-center gap-3 shrink-0">
                    <button type="button"
                            class="hover:bg-slate-100 text-slate-500 transition-all p-2 rounded-xl cursor-pointer relative">
                        <span class="material-symbols-outlined text-[22px]">notifications</span>
                        <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full border-2 border-white"></span>
                    </button>

                    <div class="h-8 w-px bg-slate-200"></div>

                    <a href="{{ route('super-admin.tenants.create') }}"
                       class="bg-emerald-600 text-white px-5 py-2.5 rounded-xl hover:bg-emerald-500 hover:shadow-lg hover:shadow-emerald-500/30 hover:-translate-y-0.5 transition-all font-semibold text-sm shadow-sm flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">add</span>
                        Tambah Desa
                    </a>

                    <div class="ml-1 relative group cursor-pointer">
                        @php
                            $user = auth()->user();
                            $initial = $user?->name ? mb_strtoupper(mb_substr($user->name, 0, 1)) : 'S';
                        @endphp
                        <div class="w-10 h-10 rounded-xl border-2 border-white shadow-sm group-hover:border-emerald-200 transition-all bg-gradient-to-br from-emerald-500 to-emerald-700 flex items-center justify-center text-white font-bold text-sm">
                            {{ $initial }}
                        </div>
                        <div class="absolute bottom-0 right-0 w-3 h-3 bg-green-500 border-2 border-white rounded-full"></div>
                    </div>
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

    {{-- Chart.js — loaded globally for dashboard and analytics pages --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    @stack('scripts')
</body>
</html>
