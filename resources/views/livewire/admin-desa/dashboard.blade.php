<div>
    {{-- Stat Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6" wire:poll.30s="loadStats">
        @foreach($stats as $key => $stat)
            @php
                $colorMap = [
                    'blue' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-600', 'ring' => 'ring-blue-100'],
                    'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-600', 'ring' => 'ring-amber-100'],
                    'rose' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-600', 'ring' => 'ring-rose-100'],
                    'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-600', 'ring' => 'ring-emerald-100'],
                ];
                $colors = $colorMap[$stat['color']] ?? $colorMap['blue'];
            @endphp
            <div class="premium-card p-5">
                <div class="flex items-center justify-between mb-3">
                    <div class="w-10 h-10 rounded-xl {{ $colors['bg'] }} {{ $colors['text'] }} ring-1 {{ $colors['ring'] }} flex items-center justify-center">
                        <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' 1;">{{ $stat['icon'] }}</span>
                    </div>
                </div>
                <div class="text-2xl font-bold text-slate-800" style="font-family: var(--font-display);">
                    {{ number_format($stat['value']) }}
                </div>
                <p class="text-xs text-slate-500 mt-1 font-medium">{{ $stat['label'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Recent Reports --}}
    <div class="premium-card p-6 mt-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-slate-800" style="font-family: var(--font-display);">
                Laporan Terbaru
            </h3>
            <a href="{{ route('admin.reports') }}"
               class="text-sm font-medium hover:underline"
               style="color: var(--tenant-primary);">
                Lihat Semua
            </a>
        </div>

        @if(count($recentReports) > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-100">
                            <th class="text-left py-3 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Judul</th>
                            <th class="text-left py-3 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Kategori</th>
                            <th class="text-left py-3 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="text-left py-3 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pelapor</th>
                            <th class="text-left py-3 px-2 text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentReports as $report)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-2 font-medium text-slate-700">{{ $report['title'] }}</td>
                                <td class="py-3 px-2">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ ucfirst($report['category']) }}
                                    </span>
                                </td>
                                <td class="py-3 px-2">
                                    @php
                                        $statusColors = [
                                            'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'resolved' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        ];
                                        $statusLabels = [
                                            'pending' => 'Pending',
                                            'in_progress' => 'Diproses',
                                            'resolved' => 'Selesai',
                                            'rejected' => 'Ditolak',
                                        ];
                                        $sColor = $statusColors[$report['status']] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                                        $sLabel = $statusLabels[$report['status']] ?? $report['status'];
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $sColor }}">
                                        {{ $sLabel }}
                                    </span>
                                </td>
                                <td class="py-3 px-2 text-slate-600">{{ $report['reporter_name'] }}</td>
                                <td class="py-3 px-2 text-slate-500 text-xs">{{ $report['created_at'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-8 text-slate-400">
                <span class="material-symbols-outlined text-[40px] mb-2">inbox</span>
                <p class="text-sm">Belum ada laporan masuk</p>
            </div>
        @endif
    </div>
</div>
