@php
    $formatBytes = function (int $bytes): string {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = min($power, count($units) - 1);
        $value = $bytes / (1024 ** $power);
        $formatted = (string) round($value, 1);
        if (str_ends_with($formatted, '.0')) {
            $formatted = substr($formatted, 0, -2);
        }
        return $formatted . ' ' . $units[$power];
    };

    $statusBadge = function (string $status): array {
        return match ($status) {
            'completed' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200', 'dot' => '#10b981', 'label' => 'Selesai', 'pulsing' => false],
            'queued', 'running' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'dot' => '#f59e0b', 'label' => \Illuminate\Support\Str::title($status), 'pulsing' => true],
            'failed' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200', 'dot' => '#e11d48', 'label' => 'Gagal', 'pulsing' => false],
            default => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'border' => 'border-slate-200', 'dot' => '#94a3b8', 'label' => \Illuminate\Support\Str::title($status), 'pulsing' => false],
        };
    };

    $hasInflightBackup = $backups->contains(fn ($b) => in_array($b->status, ['queued', 'running'], true));
    $pollInterval = $hasInflightBackup ? '5s' : '30s';
@endphp

<div class="space-y-6" wire:poll.{{ $pollInterval }}>

    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Backup &amp; Keamanan
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Kelola backup database, pulihkan data, dan respons insiden keamanan platform.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" wire:click="createBackup" wire:loading.attr="disabled" wire:target="createBackup"
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-md hover:bg-emerald-700 transition-colors">
                <span class="material-symbols-outlined text-[18px]">cloud_upload</span>
                <span wire:loading.remove wire:target="createBackup">Backup Sekarang</span>
                <span wire:loading wire:target="createBackup">Memproses…</span>
            </button>
        </div>
    </div>

    {{-- Flash messages --}}
    @if (session()->has('backup-flash'))
        <div class="rounded-2xl border border-emerald-200/60 bg-emerald-50 px-5 py-3 text-sm font-medium text-emerald-700 flex items-center gap-2 animate-fade-slide-up"
             role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            {{ session('backup-flash') }}
        </div>
    @endif

    @if (session()->has('backup-error'))
        <div class="rounded-2xl border border-rose-200/60 bg-rose-50 px-5 py-3 text-sm font-medium text-rose-700 flex items-center gap-2 animate-fade-slide-up"
             role="alert">
            <span class="material-symbols-outlined text-[18px]">error</span>
            {{ session('backup-error') }}
        </div>
    @endif

    @if (session()->has('security-flash'))
        <div class="rounded-2xl border border-emerald-200/60 bg-emerald-50 px-5 py-3 text-sm font-medium text-emerald-700 flex items-center gap-2 animate-fade-slide-up"
             role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            {{ session('security-flash') }}
        </div>
    @endif

    {{-- Two columns: Backup (left) + Security (right) --}}
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">

        {{-- Column 1: Backup --}}
        <div class="premium-card p-6 animate-fade-slide-up delay-100">
            <header class="mb-4">
                <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                    Riwayat Backup
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Daftar backup terbaru. Backup harian dijadwalkan otomatis pukul 02:00 WIB.
                </p>
            </header>

            <div class="overflow-x-auto rounded-xl border border-slate-200/70">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/70">
                            <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu</th>
                            <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Tipe</th>
                            <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Ukuran</th>
                            <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($backups->count() > 0)
                            @foreach ($backups as $backup)
                                @php
                                    $badge = $statusBadge($backup->status);
                                    $isInflight = in_array($backup->status, ['queued', 'running'], true);
                                @endphp
                                <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors" wire:key="backup-row-{{ $backup->id }}">
                                    <td class="py-3 px-4">
                                        <div class="text-sm font-semibold text-slate-800">
                                            {{ $backup->created_at?->format('d M Y H:i') }}
                                        </div>
                                        <div class="text-[11px] text-slate-500">#{{ $backup->id }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-1 rounded-md {{ $backup->type === 'manual' ? 'bg-blue-50 text-blue-700 border border-blue-200/60' : 'bg-slate-100 text-slate-700 border border-slate-200/60' }}">
                                            {{ \Illuminate\Support\Str::title($backup->type) }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-sm text-slate-700">
                                        {{ $formatBytes((int) $backup->size) }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['border'] }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $badge['pulsing'] ? 'animate-pulse' : '' }}" style="background-color: {{ $badge['dot'] }};"></span>
                                                {{ $badge['label'] }}
                                            </span>
                                            @if ($isInflight)
                                                <div class="h-1.5 w-16 rounded-full bg-amber-100 overflow-hidden" aria-hidden="true">
                                                    <div class="h-full w-1/3 bg-amber-500 animate-pulse"></div>
                                                </div>
                                            @endif
                                        </div>
                                        @if ($backup->status === 'failed' && $backup->error)
                                            <div class="text-[11px] text-rose-600 mt-1 truncate max-w-[18rem]" title="{{ $backup->error }}">
                                                {{ $backup->error }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        @if ($backup->status === 'completed')
                                            <button type="button" wire:click="startRestore({{ $backup->id }})"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 border border-slate-200 bg-white hover:bg-slate-50 transition-colors">
                                                <span class="material-symbols-outlined text-[16px]">restore</span>
                                                Restore
                                            </button>
                                        @else
                                            <span class="text-[11px] text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="text-center py-12 text-sm text-slate-500">
                                    <div class="flex flex-col items-center gap-2">
                                        <span class="material-symbols-outlined text-[32px] text-slate-300">backup</span>
                                        Belum ada backup tercatat. Klik "Backup Sekarang" untuk memulai.
                                    </div>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Column 2: Security --}}
        <div class="space-y-6">

            {{-- Active sessions + summary cards --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 animate-fade-slide-up delay-100">
                <div class="premium-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-slate-500">Sesi Aktif</p>
                            <p class="text-3xl font-bold text-slate-800 mt-1.5" style="font-family: var(--font-display);">
                                @if ($activeSessions === null)
                                    <span class="text-base text-slate-400 font-medium">Tidak tersedia</span>
                                @else
                                    {{ number_format($activeSessions) }}
                                @endif
                            </p>
                            <p class="text-[11px] text-slate-500 mt-1">Pengguna login saat ini.</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                            <span class="material-symbols-outlined text-[22px]">groups</span>
                        </div>
                    </div>
                </div>

                <div class="premium-card p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-slate-500">IP Diblokir</p>
                            <p class="text-3xl font-bold text-slate-800 mt-1.5" style="font-family: var(--font-display);">
                                {{ number_format($blockedIps->count()) }}
                            </p>
                            <p class="text-[11px] text-slate-500 mt-1">Daftar blokir aktif.</p>
                        </div>
                        <div class="p-2.5 rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                            <span class="material-symbols-outlined text-[22px]">block</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Block IP form --}}
            <div class="premium-card p-6 animate-fade-slide-up delay-200">
                <div class="flex items-center justify-between gap-3 mb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-800" style="font-family: var(--font-display);">
                            Blokir IP Manual
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            IP yang diblokir akan ditolak dengan HTTP 403 oleh middleware platform.
                        </p>
                    </div>
                </div>

                <form wire:submit.prevent="blockIp" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-4">
                        <label for="blockIpAddress" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Alamat IP <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <input id="blockIpAddress" type="text" wire:model="blockIpAddress"
                               placeholder="contoh: 198.51.100.42"
                               class="w-full mt-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" required />
                        @error('blockIpAddress')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-6">
                        <label for="blockReason" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Alasan (opsional)
                        </label>
                        <input id="blockReason" type="text" wire:model="blockReason"
                               placeholder="contoh: brute force login attempts"
                               class="w-full mt-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit"
                                class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-md hover:bg-emerald-700 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">block</span>
                            Blokir
                        </button>
                    </div>
                </form>
            </div>

            {{-- Failed login attempts (24h) --}}
            <div class="premium-card p-6 animate-fade-slide-up delay-300">
                <header class="mb-4">
                    <h3 class="text-base font-bold text-slate-800" style="font-family: var(--font-display);">
                        Login Gagal (24 jam terakhir)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kelompok berdasarkan alamat IP. Klik 'Block IP' untuk memblokir IP yang mencurigakan.
                    </p>
                </header>

                <div class="overflow-x-auto rounded-xl border border-slate-200/70">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200/70">
                                <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">IP</th>
                                <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Percobaan</th>
                                <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Terakhir</th>
                                <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if ($failedLogins->count() > 0)
                                @foreach ($failedLogins as $entry)
                                    <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors" wire:key="failed-{{ $entry->ip_address }}">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-sm text-slate-800">{{ $entry->ip_address }}</span>
                                                @if ($entry->is_blocked)
                                                    <span class="inline-flex items-center gap-1.5 text-[11px] px-2.5 py-1 rounded-md font-bold border shadow-sm bg-rose-50 text-rose-700 border-rose-200">
                                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: #e11d48;"></span>
                                                        Diblokir
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right font-bold text-slate-800">
                                            {{ number_format($entry->attempts) }}
                                        </td>
                                        <td class="py-3 px-4 text-sm text-slate-600">
                                            {{ $entry->last_seen->diffForHumans() }}
                                            <div class="text-[11px] text-slate-400">
                                                {{ $entry->last_seen->format('d M Y H:i') }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            @if ($entry->is_blocked)
                                                <span class="text-[11px] text-slate-400">—</span>
                                            @else
                                                <button type="button"
                                                        wire:click="$set('blockIpAddress', '{{ $entry->ip_address }}')"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-700 border border-slate-200 bg-white hover:bg-slate-50 transition-colors">
                                                    <span class="material-symbols-outlined text-[16px]">block</span>
                                                    Block IP
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="4" class="text-center py-12 text-sm text-slate-500">
                                        <div class="flex flex-col items-center gap-2">
                                            <span class="material-symbols-outlined text-[32px] text-slate-300">shield_lock</span>
                                            Tidak ada login gagal dalam 24 jam terakhir.
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Active blocked IP list --}}
            @if ($blockedIps->isNotEmpty())
                <div class="premium-card p-6 animate-fade-slide-up delay-400">
                    <header class="mb-4">
                        <h3 class="text-base font-bold text-slate-800" style="font-family: var(--font-display);">
                            Daftar IP Diblokir
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            IP yang sedang aktif diblokir oleh platform.
                        </p>
                    </header>

                    <div class="overflow-x-auto rounded-xl border border-slate-200/70">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200/70">
                                    <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">IP</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Alasan</th>
                                    <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Diblokir</th>
                                    <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($blockedIps as $blocked)
                                    <tr class="border-b border-slate-100 hover:bg-slate-50/50 transition-colors" wire:key="blocked-row-{{ $blocked->id }}">
                                        <td class="py-3 px-4 font-mono text-sm text-slate-800">
                                            {{ $blocked->ip_address }}
                                        </td>
                                        <td class="py-3 px-4 text-sm text-slate-600">
                                            {{ $blocked->reason ?: '—' }}
                                        </td>
                                        <td class="py-3 px-4 text-sm text-slate-600">
                                            {{ $blocked->created_at?->diffForHumans() }}
                                            @if ($blocked->blockedBy)
                                                <div class="text-[11px] text-slate-400">
                                                    oleh {{ $blocked->blockedBy->name }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <button type="button"
                                                    wire:click="unblockIp({{ $blocked->id }})"
                                                    wire:confirm="Buka blokir IP {{ $blocked->ip_address }}?"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                                                <span class="material-symbols-outlined text-[16px]">lock_open</span>
                                                Buka Blokir
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Restore confirmation modal --}}
    @if ($restoreId !== null)
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4"
             role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm"
                 wire:click="cancelRestore"></div>

            <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200/80 overflow-hidden">
                <header class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-100 bg-rose-50/40">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-xl bg-rose-100 text-rose-700">
                            <span class="material-symbols-outlined text-[22px]">warning</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-rose-800" style="font-family: var(--font-display);">
                                Pulihkan Backup #{{ $restoreId }}
                            </h3>
                            <p class="text-xs text-rose-700/80 mt-0.5">
                                Database saat ini akan ditimpa oleh isi backup. Tindakan ini tidak dapat dibatalkan.
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="cancelRestore"
                            class="text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors p-1.5 rounded-lg"
                            aria-label="Tutup">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </header>

                <form wire:submit.prevent="restore" class="px-6 py-5 space-y-4">
                    <p class="text-sm text-slate-700">
                        Untuk melanjutkan, ketik nama platform <strong class="font-semibold text-slate-900">{{ $platformName }}</strong>
                        di kolom di bawah persis seperti di atas.
                    </p>

                    <div class="flex flex-col gap-1.5">
                        <label for="confirmText" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Konfirmasi <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <input id="confirmText" type="text" wire:model.live="confirmText"
                               placeholder="Ketik {{ $platformName }}"
                               autocomplete="off"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" required />
                        @error('confirmText')
                            <p class="text-[11px] font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <footer class="flex justify-end items-center gap-3 pt-4 border-t border-slate-100 -mx-6 -mb-5 px-6 py-4 bg-slate-50/60">
                        <button type="button" wire:click="cancelRestore"
                                class="px-4 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-md hover:bg-emerald-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                                {{ $confirmText !== $platformName ? 'disabled' : '' }}>
                            <span class="material-symbols-outlined text-[18px]">restore</span>
                            Pulihkan Sekarang
                        </button>
                    </footer>
                </form>
            </div>
        </div>
    @endif
</div>
