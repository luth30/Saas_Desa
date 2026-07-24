@php
    $statusBadge = function (string $status): array {
        return match ($status) {
            'sent' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'border-emerald-200', 'dot' => '#10b981', 'label' => 'Terkirim'],
            'scheduled' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'border-blue-200', 'dot' => '#3b82f6', 'label' => 'Terjadwal'],
            'draft' => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'border' => 'border-slate-200', 'dot' => '#94a3b8', 'label' => 'Draft'],
            'queued' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'border-amber-200', 'dot' => '#f59e0b', 'label' => 'Antrian'],
            'failed' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'border-rose-200', 'dot' => '#e11d48', 'label' => 'Gagal'],
            default => ['bg' => 'bg-slate-100', 'text' => 'text-slate-600', 'border' => 'border-slate-200', 'dot' => '#94a3b8', 'label' => ucfirst($status)],
        };
    };

    $targetLabel = function (string $type): string {
        return match ($type) {
            'all' => 'Semua Desa',
            'regional' => 'Regional',
            'plan' => 'Paket Langganan',
            'specific' => 'Desa Tertentu',
            default => ucfirst($type),
        };
    };
@endphp

<div class="space-y-6">

    {{-- Page header --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4 animate-fade-slide-up">
        <div>
            <h2 class="text-3xl font-bold text-slate-800 tracking-tight mb-1"
                style="font-family: var(--font-display);">
                Siaran Pengumuman
            </h2>
            <p class="text-sm text-slate-500 font-medium">
                Kirim pengumuman ke seluruh tenant atau segmen tertentu.
            </p>
        </div>
    </div>

    {{-- Flash messages --}}
    @if (session()->has('broadcast-flash'))
        <div class="rounded-2xl border border-emerald-200/60 bg-emerald-50 px-5 py-3 text-sm font-medium text-emerald-700 flex items-center gap-2 animate-fade-slide-up"
             role="status">
            <span class="material-symbols-outlined text-[18px]">check_circle</span>
            {{ session('broadcast-flash') }}
        </div>
    @endif

    {{-- Main grid: Composer (left) + Preview & Effectiveness (right) --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

        {{-- Left column: Composition form + History --}}
        <div class="xl:col-span-2 space-y-6">

            {{-- Composition form --}}
            <div class="premium-card p-6 animate-fade-slide-up delay-100">
                <header class="mb-5">
                    <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                        Komposisi Siaran
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Tulis pengumuman dan pilih target penerima.
                    </p>
                </header>

                <form wire:submit.prevent="submit" class="space-y-5">
                    {{-- Title --}}
                    <div>
                        <label for="broadcast-title" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Judul Siaran <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <input id="broadcast-title" type="text" wire:model="title"
                               placeholder="contoh: Pemeliharaan Sistem 15 Juni 2025"
                               class="w-full mt-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                        @error('title')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Target type --}}
                    <div>
                        <label class="text-xs font-semibold text-slate-700 tracking-wide">
                            Target Penerima <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-1.5">
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="targetType" value="all" class="peer sr-only" />
                                <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition-all">
                                    <span class="material-symbols-outlined text-[18px]">public</span>
                                    Semua Desa
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="targetType" value="regional" class="peer sr-only" />
                                <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition-all">
                                    <span class="material-symbols-outlined text-[18px]">location_on</span>
                                    Regional
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="targetType" value="plan" class="peer sr-only" />
                                <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition-all">
                                    <span class="material-symbols-outlined text-[18px]">credit_card</span>
                                    Paket
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="targetType" value="specific" class="peer sr-only" />
                                <div class="flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition-all">
                                    <span class="material-symbols-outlined text-[18px]">checklist</span>
                                    Spesifik
                                </div>
                            </label>
                        </div>
                        @error('targetType')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Regional filter (shown when target = regional) --}}
                    @if ($targetType === 'regional')
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                            <label class="text-xs font-semibold text-slate-700 tracking-wide">
                                Pilih Provinsi
                            </label>
                            <div class="flex flex-wrap gap-2 mt-2">
                                @if (count($availableProvinsi) > 0)
                                    @foreach ($availableProvinsi as $prov)
                                        <label class="cursor-pointer">
                                            <input type="checkbox" wire:model="targetFilter.provinsi" value="{{ $prov }}" class="peer sr-only" />
                                            <span class="inline-flex px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-600 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition-all">
                                                {{ $prov }}
                                            </span>
                                        </label>
                                    @endforeach
                                @else
                                    <p class="text-xs text-slate-400">Belum ada data provinsi.</p>
                                @endif
                            </div>
                            @error('targetFilter.provinsi')
                                <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Plan filter (shown when target = plan) --}}
                    @if ($targetType === 'plan')
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                            <label class="text-xs font-semibold text-slate-700 tracking-wide">
                                Pilih Paket Langganan
                            </label>
                            <div class="flex flex-wrap gap-2 mt-2">
                                @foreach ($availablePlans as $plan)
                                    <label class="cursor-pointer">
                                        <input type="checkbox" wire:model="targetFilter.plans" value="{{ $plan }}" class="peer sr-only" />
                                        <span class="inline-flex px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-600 peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700 transition-all">
                                            {{ ucfirst($plan) }}
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('targetFilter.plans')
                                <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Specific tenants (shown when target = specific) --}}
                    @if ($targetType === 'specific')
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                            <label class="text-xs font-semibold text-slate-700 tracking-wide">
                                Pilih Desa
                            </label>
                            <div class="max-h-48 overflow-y-auto mt-2 space-y-1">
                                @foreach ($tenants as $tenant)
                                    <label class="flex items-center gap-3 px-3 py-2 rounded-lg hover:bg-white cursor-pointer transition-colors">
                                        <input type="checkbox" wire:model="targetFilter.tenant_ids" value="{{ $tenant->id }}"
                                               class="w-4 h-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500/20" />
                                        <span class="text-sm text-slate-700">{{ $tenant->name }}</span>
                                        <span class="text-[11px] text-slate-400 ml-auto">{{ $tenant->provinsi ?? '-' }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('targetFilter.tenant_ids')
                                <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Content (rich text area) --}}
                    <div>
                        <label for="broadcast-content" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Konten Siaran <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <textarea id="broadcast-content" wire:model="content" rows="6"
                                  placeholder="Tulis isi pengumuman di sini..."
                                  class="w-full mt-1.5 px-4 py-3 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all resize-y"></textarea>
                        @error('content')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Attachment --}}
                    <div>
                        <label for="broadcast-attachment" class="text-xs font-semibold text-slate-700 tracking-wide">
                            Lampiran (opsional)
                        </label>
                        <div class="mt-1.5 flex items-center gap-3">
                            <label for="broadcast-attachment"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-700 cursor-pointer hover:bg-slate-50 transition-colors">
                                <span class="material-symbols-outlined text-[18px]">attach_file</span>
                                Pilih File
                            </label>
                            <input id="broadcast-attachment" type="file" wire:model="attachment" class="sr-only" />
                            @if ($attachment)
                                <span class="text-xs text-slate-600 truncate max-w-[200px]">
                                    {{ $attachment->getClientOriginalName() }}
                                </span>
                            @endif
                        </div>
                        @error('attachment')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Schedule mode --}}
                    <div>
                        <label class="text-xs font-semibold text-slate-700 tracking-wide">
                            Mode Pengiriman <span class="text-rose-500" aria-hidden="true">*</span>
                        </label>
                        <div class="grid grid-cols-3 gap-3 mt-1.5">
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="scheduleMode" value="now" class="peer sr-only" />
                                <div class="flex flex-col items-center gap-1 px-4 py-3 rounded-xl border border-slate-200 bg-white text-center peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-all">
                                    <span class="material-symbols-outlined text-[20px] text-slate-500 peer-checked:text-emerald-600">send</span>
                                    <span class="text-xs font-semibold text-slate-700">Kirim Sekarang</span>
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="scheduleMode" value="scheduled" class="peer sr-only" />
                                <div class="flex flex-col items-center gap-1 px-4 py-3 rounded-xl border border-slate-200 bg-white text-center peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-all">
                                    <span class="material-symbols-outlined text-[20px] text-slate-500 peer-checked:text-emerald-600">schedule</span>
                                    <span class="text-xs font-semibold text-slate-700">Terjadwal</span>
                                </div>
                            </label>
                            <label class="relative cursor-pointer">
                                <input type="radio" wire:model.live="scheduleMode" value="draft" class="peer sr-only" />
                                <div class="flex flex-col items-center gap-1 px-4 py-3 rounded-xl border border-slate-200 bg-white text-center peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-all">
                                    <span class="material-symbols-outlined text-[20px] text-slate-500 peer-checked:text-emerald-600">draft</span>
                                    <span class="text-xs font-semibold text-slate-700">Simpan Draft</span>
                                </div>
                            </label>
                        </div>
                        @error('scheduleMode')
                            <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Scheduled datetime (shown when mode = scheduled) --}}
                    @if ($scheduleMode === 'scheduled')
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                            <label for="broadcast-scheduled-at" class="text-xs font-semibold text-slate-700 tracking-wide">
                                Waktu Pengiriman <span class="text-rose-500" aria-hidden="true">*</span>
                            </label>
                            <input id="broadcast-scheduled-at" type="datetime-local" wire:model="scheduledAt"
                                   class="w-full mt-1.5 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                            @error('scheduledAt')
                                <p class="text-[11px] font-medium text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    {{-- Submit buttons --}}
                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit"
                                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-sm hover:bg-emerald-500 hover:shadow-emerald-500/30 hover:-translate-y-0.5 transition-all"
                                wire:loading.attr="disabled"
                                wire:loading.class="opacity-60 cursor-wait">
                            <span class="material-symbols-outlined text-[18px]" wire:loading.remove wire:target="submit">
                                @if ($scheduleMode === 'now')
                                    send
                                @elseif ($scheduleMode === 'scheduled')
                                    schedule_send
                                @else
                                    save
                                @endif
                            </span>
                            <span class="material-symbols-outlined text-[18px] animate-spin" wire:loading wire:target="submit">progress_activity</span>
                            @if ($scheduleMode === 'now')
                                Kirim Sekarang
                            @elseif ($scheduleMode === 'scheduled')
                                Jadwalkan
                            @else
                                Simpan Draft
                            @endif
                        </button>

                        <button type="button" wire:click="resetForm"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-medium text-slate-600 hover:bg-slate-50 transition-colors">
                            <span class="material-symbols-outlined text-[18px]">restart_alt</span>
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            {{-- History table --}}
            <div class="premium-card p-6 animate-fade-slide-up delay-200">
                <header class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-5">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                            Riwayat Siaran
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Daftar semua siaran yang pernah dibuat.
                        </p>
                    </div>

                    {{-- History filters --}}
                    <div class="flex items-center gap-3 flex-wrap">
                        <select wire:model.live="statusFilter"
                                class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-medium text-slate-700 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all">
                            <option value="">Semua Status</option>
                            <option value="sent">Terkirim</option>
                            <option value="scheduled">Terjadwal</option>
                            <option value="draft">Draft</option>
                            <option value="queued">Antrian</option>
                            <option value="failed">Gagal</option>
                        </select>
                        <input type="date" wire:model.live="fromDate" placeholder="Dari"
                               class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                        <input type="date" wire:model.live="toDate" placeholder="Sampai"
                               class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs text-slate-700 outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 transition-all" />
                        @if ($statusFilter || $fromDate || $toDate)
                            <button type="button" wire:click="clearFilters"
                                    class="text-xs font-medium text-slate-500 hover:text-slate-700 transition-colors">
                                Reset
                            </button>
                        @endif
                    </div>
                </header>

                {{-- Table --}}
                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200/80">
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-600 uppercase tracking-wider">Judul</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-600 uppercase tracking-wider">Target</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-600 uppercase tracking-wider">Waktu Kirim</th>
                                <th class="text-left px-4 py-3 text-xs font-semibold text-slate-600 uppercase tracking-wider">Status</th>
                                <th class="text-right px-4 py-3 text-xs font-semibold text-slate-600 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @if ($history->count() > 0)
                                @foreach ($history as $broadcast)
                                    @php $badge = $statusBadge($broadcast->status); @endphp
                                    <tr class="hover:bg-slate-50/50 transition-colors">
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-slate-800 truncate max-w-[200px]">{{ $broadcast->title }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-xs text-slate-600">{{ $targetLabel($broadcast->target_type) }}</span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="text-xs text-slate-500">
                                                @if ($broadcast->sent_at)
                                                    {{ $broadcast->sent_at->format('d M Y H:i') }}
                                                @elseif ($broadcast->scheduled_at)
                                                    {{ $broadcast->scheduled_at->format('d M Y H:i') }}
                                                @else
                                                    —
                                                @endif
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $badge['bg'] }} {{ $badge['text'] }} {{ $badge['border'] }}">
                                                <svg width="6" height="6" viewBox="0 0 6 6" fill="none">
                                                    <circle cx="3" cy="3" r="3" fill="{{ $badge['dot'] }}"/>
                                                </svg>
                                                {{ $badge['label'] }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            @if ($broadcast->status === 'sent' || $broadcast->status === 'failed')
                                                <button type="button" wire:click="resendBroadcast({{ $broadcast->id }})"
                                                        class="text-xs font-medium text-emerald-600 hover:text-emerald-700 transition-colors">
                                                    Kirim Ulang
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center">
                                        <span class="material-symbols-outlined text-[32px] text-slate-300 mb-2">campaign</span>
                                        <p class="text-sm text-slate-400">Belum ada riwayat siaran.</p>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if ($history->hasPages())
                    <div class="mt-4">
                        {{ $history->links() }}
                    </div>
                @endif
            </div>

        </div>

        {{-- Right column: Effectiveness + Mobile Preview --}}
        <div class="xl:col-span-1 space-y-6">

            {{-- Efektivitas Siaran panel --}}
            <div class="premium-card p-6 animate-fade-slide-up delay-200">
                <header class="mb-4">
                    <h3 class="text-sm font-bold text-slate-800" style="font-family: var(--font-display);">
                        Efektivitas Siaran
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Bulan ini</p>
                </header>

                <div class="space-y-4">
                    {{-- Total Reach --}}
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center ring-1 ring-emerald-100">
                            <span class="material-symbols-outlined text-emerald-600 text-[20px]">group</span>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                                {{ number_format($effectiveness['total_reach'] ?? 0) }}
                            </p>
                            <p class="text-[11px] text-slate-500">Total Jangkauan</p>
                        </div>
                    </div>

                    {{-- Average Read Rate --}}
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 flex items-center justify-center ring-1 ring-blue-100">
                            <span class="material-symbols-outlined text-blue-600 text-[20px]">visibility</span>
                        </div>
                        <div>
                            @php $readRate = ($effectiveness['average_read_rate'] ?? 0) * 100; @endphp
                            <p class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                                {{ number_format($readRate, 1) }}%
                            </p>
                            <p class="text-[11px] text-slate-500">Rata-rata Dibaca</p>
                        </div>
                    </div>

                    {{-- Broadcasts Count --}}
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-amber-50 flex items-center justify-center ring-1 ring-amber-100">
                            <span class="material-symbols-outlined text-amber-600 text-[20px]">campaign</span>
                        </div>
                        <div>
                            <p class="text-lg font-bold text-slate-800" style="font-family: var(--font-display);">
                                {{ number_format($effectiveness['broadcasts_count'] ?? 0) }}
                            </p>
                            <p class="text-[11px] text-slate-500">Siaran Terkirim</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile Preview Card --}}
            <div class="premium-card p-6 animate-fade-slide-up delay-300">
                <header class="mb-4">
                    <h3 class="text-sm font-bold text-slate-800" style="font-family: var(--font-display);">
                        Preview Mobile
                    </h3>
                    <p class="text-[11px] text-slate-500 mt-0.5">Tampilan notifikasi di perangkat</p>
                </header>

                {{-- Phone mockup --}}
                <div class="mx-auto w-full max-w-[260px]">
                    <div class="rounded-[24px] border-2 border-slate-200 bg-slate-50 p-3 shadow-inner">
                        {{-- Status bar --}}
                        <div class="flex items-center justify-between px-2 py-1 mb-2">
                            <span class="text-[9px] font-semibold text-slate-400">9:41</span>
                            <div class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-[10px] text-slate-400">signal_cellular_alt</span>
                                <span class="material-symbols-outlined text-[10px] text-slate-400">wifi</span>
                                <span class="material-symbols-outlined text-[10px] text-slate-400">battery_full</span>
                            </div>
                        </div>

                        {{-- Notification card --}}
                        <div class="rounded-2xl bg-white border border-slate-200 p-3 shadow-sm">
                            <div class="flex items-start gap-2">
                                <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center flex-shrink-0">
                                    <span class="material-symbols-outlined text-emerald-600 text-[16px]">campaign</span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-[10px] font-bold text-slate-800 truncate">
                                        {{ $title ?: 'Judul Siaran' }}
                                    </p>
                                    <p class="text-[9px] text-slate-500 mt-0.5 line-clamp-2">
                                        {{ $content ? \Illuminate\Support\Str::limit(strip_tags($content), 80) : 'Isi konten siaran akan muncul di sini...' }}
                                    </p>
                                    <p class="text-[8px] text-slate-400 mt-1">DesaEtam · Baru saja</p>
                                </div>
                            </div>
                        </div>

                        {{-- Bottom indicator --}}
                        <div class="flex justify-center mt-3">
                            <div class="w-24 h-1 rounded-full bg-slate-300"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
