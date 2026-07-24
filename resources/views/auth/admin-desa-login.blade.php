<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Desa Login — Desa Etam</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        .font-sora { font-family: 'Sora', sans-serif; }
        .font-inter { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="font-inter antialiased min-h-screen flex flex-col" x-data="{ show: false }">

    {{-- Background --}}
    <div class="fixed inset-0 -z-10 bg-cover bg-center bg-no-repeat"
         style="background-image: url('/images/login-bg.jpg'); background-color: #0f172a;">
        <div class="absolute inset-0 bg-black/30"></div>
    </div>

    {{-- Top Navbar --}}
    <nav class="relative z-10 flex items-center justify-between px-8 py-5">
        <div class="flex items-center gap-2">
            <span class="font-sora text-2xl font-bold text-emerald-400">Desa Etam</span>
        </div>
        <div class="flex items-center gap-4">
            <button class="text-white/80 hover:text-white transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <line x1="2" y1="12" x2="22" y2="12"/>
                    <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                </svg>
            </button>
            <button class="text-white/80 hover:text-white transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
            </button>
        </div>
    </nav>

    {{-- Main Content --}}
    <main class="relative z-10 flex-1 flex items-center px-8 md:px-16 lg:px-24 py-8">
        <div class="w-full flex flex-col lg:flex-row items-center lg:items-stretch gap-12 lg:gap-20">

            {{-- Login Card (Left Side) --}}
            <div class="w-full max-w-md bg-white/80 backdrop-blur-xl border border-white/40 rounded-3xl shadow-2xl p-8 md:p-10 order-2 lg:order-1">
                {{-- Badge --}}
                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-emerald-100 text-emerald-700 rounded-full text-sm font-medium mb-5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                    Admin Desa
                </div>

                <h1 class="font-sora text-2xl md:text-3xl font-bold text-gray-900 mb-2">Login Admin Desa</h1>
                <p class="text-gray-600 mb-8">Kelola transformasi digital desa Anda</p>

                {{-- Validation Errors --}}
                @if ($errors->any())
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                        <ul class="text-sm text-red-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ url('/admin/login') }}" class="space-y-5">
                    @csrf

                    {{-- Email Field --}}
                    <div>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                            </span>
                            <input type="email" name="email" value="{{ old('email') }}"
                                   placeholder="admin@desa.lumina"
                                   class="w-full pl-12 pr-4 py-3.5 bg-white/70 border border-gray-200 rounded-xl text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition"
                                   required autofocus>
                        </div>
                    </div>

                    {{-- Password Field --}}
                    <div>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-gray-400">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                                </svg>
                            </span>
                            <input :type="show ? 'text' : 'password'" name="password"
                                   placeholder="••••••••"
                                   class="w-full pl-12 pr-12 py-3.5 bg-white/70 border border-gray-200 rounded-xl text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition"
                                   required>
                            <button type="button" x-on:click="show = !show"
                                    class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition">
                                <svg x-show="!show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg x-show="show" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                        <div class="flex justify-end mt-2">
                            <a href="#" class="text-sm text-emerald-600 hover:text-emerald-700 font-medium transition">Lupa kata sandi?</a>
                        </div>
                    </div>

                    {{-- Submit Button --}}
                    <button type="submit"
                            class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-xl shadow-lg shadow-emerald-600/30 transition duration-200 flex items-center justify-center gap-2">
                        Masuk ke Dasbor Desa
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M5 12h14M12 5l7 7-7 7"/>
                        </svg>
                    </button>
                </form>

                {{-- Security Badge --}}
                <div class="mt-6 p-4 bg-emerald-50/80 border border-emerald-100 rounded-xl flex items-start gap-3">
                    <svg class="w-5 h-5 text-emerald-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <div>
                        <p class="text-sm font-semibold text-emerald-800">Sistem Terenkripsi</p>
                        <p class="text-xs text-emerald-700 mt-0.5">Keamanan data desa dilindungi oleh enkripsi 256-bit standar industri.</p>
                    </div>
                </div>
            </div>

            {{-- Right Side Content --}}
            <div class="flex-1 flex flex-col justify-center order-1 lg:order-2 text-white max-w-xl">
                <h2 class="font-sora text-3xl md:text-4xl lg:text-5xl font-extrabold leading-tight mb-6">
                    Masa Depan Desa<br>Dimulai Dari Sini
                </h2>
                <p class="text-lg text-white/90 leading-relaxed mb-10">
                    Berdayakan komunitas lokal Anda melalui ekosistem digital terpadu. Platform cerdas untuk pengelolaan desa modern yang transparan, efisien, dan berkelanjutan.
                </p>

                {{-- Stats Row --}}
                <div class="flex flex-wrap gap-6 md:gap-10">
                    <div>
                        <p class="font-sora text-2xl md:text-3xl font-bold">150+</p>
                        <p class="text-xs uppercase tracking-wider text-white/70 mt-1">Desa Cerdas</p>
                    </div>
                    <div>
                        <p class="font-sora text-2xl md:text-3xl font-bold">24/7</p>
                        <p class="text-xs uppercase tracking-wider text-white/70 mt-1">Monitoring IoT</p>
                    </div>
                    <div>
                        <p class="font-sora text-2xl md:text-3xl font-bold">Real-time</p>
                        <p class="text-xs uppercase tracking-wider text-white/70 mt-1">Data Analytics</p>
                    </div>
                </div>
            </div>

        </div>
    </main>

    {{-- Bottom Footer --}}
    <footer class="relative z-10 flex flex-col md:flex-row items-center justify-between px-8 py-5 text-sm text-white/70">
        <span>&copy; 2024 Desa Etam Systems. All rights reserved.</span>
        <div class="flex items-center gap-4 mt-2 md:mt-0">
            <a href="#" class="hover:text-white transition">Security Architecture</a>
            <span class="text-white/40">&middot;</span>
            <a href="#" class="hover:text-white transition">Terms of Service</a>
            <span class="text-white/40">&middot;</span>
            <a href="#" class="hover:text-white transition">Privacy Policy</a>
        </div>
    </footer>

</body>
</html>
