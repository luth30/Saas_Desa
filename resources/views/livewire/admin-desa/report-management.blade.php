<div>
    @if(session()->has('success'))
        <div class="mb-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">Laporan Warga</h2>
        <select wire:model.live="filterStatus"
                class="px-4 py-2 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
            <option value="">Semua Status</option>
            <option value="pending">Pending</option>
            <option value="in_progress">Diproses</option>
            <option value="resolved">Selesai</option>
            <option value="rejected">Ditolak</option>
        </select>
    </div>

    {{-- Table --}}
    <div class="premium-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/50">
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Judul</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Kategori</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pelapor</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                        <th class="text-left py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal</th>
                        <th class="text-right py-3 px-4 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($reports->count() > 0)
                        @foreach($reports as $report)
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-700">{{ Str::limit($report->title, 40) }}</div>
                                    @if($report->admin_note)
                                        <p class="text-xs text-slate-400 mt-0.5 italic">Catatan: {{ Str::limit($report->admin_note, 50) }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                        {{ ucfirst($report->category) }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">{{ $report->reporter?->name ?? '-' }}</td>
                                <td class="py-3 px-4">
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
                                        $sColor = $statusColors[$report->status] ?? 'bg-slate-50 text-slate-700 border-slate-200';
                                        $sLabel = $statusLabels[$report->status] ?? $report->status;
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $sColor }}">
                                        {{ $sLabel }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-slate-500 text-xs">{{ $report->created_at->format('d M Y') }}</td>
                                <td class="py-3 px-4 text-right">
                                    @php $transitions = $validTransitions[$report->status] ?? []; @endphp
                                    @if(count($transitions) > 0)
                                        @if($activeReportId === $report->id)
                                            {{-- Note input --}}
                                            <div class="flex flex-col items-end gap-2">
                                                <input type="text" wire:model="adminNote"
                                                       class="w-48 px-3 py-1.5 rounded-lg border border-slate-200 text-xs focus:border-slate-400 focus:ring-1 focus:ring-slate-200 outline-none"
                                                       placeholder="Catatan admin (opsional)">
                                                <div class="flex items-center gap-1">
                                                    @foreach($transitions as $transition)
                                                        @php
                                                            $btnColors = [
                                                                'in_progress' => 'bg-blue-500 hover:bg-blue-600 text-white',
                                                                'resolved' => 'bg-emerald-500 hover:bg-emerald-600 text-white',
                                                                'rejected' => 'bg-rose-500 hover:bg-rose-600 text-white',
                                                                'pending' => 'bg-amber-500 hover:bg-amber-600 text-white',
                                                            ];
                                                            $btnLabels = [
                                                                'in_progress' => 'Proses',
                                                                'resolved' => 'Selesai',
                                                                'rejected' => 'Tolak',
                                                                'pending' => 'Buka Kembali',
                                                            ];
                                                        @endphp
                                                        <button wire:click="updateStatus({{ $report->id }}, '{{ $transition }}')"
                                                                class="px-2.5 py-1 rounded-lg text-xs font-medium transition-colors {{ $btnColors[$transition] ?? 'bg-slate-500 text-white' }}">
                                                            {{ $btnLabels[$transition] ?? ucfirst($transition) }}
                                                        </button>
                                                    @endforeach
                                                    <button wire:click="cancelNote"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors">
                                                        Batal
                                                    </button>
                                                </div>
                                            </div>
                                        @else
                                            <button wire:click="showNoteInput({{ $report->id }})"
                                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition-colors hover:bg-slate-100 text-slate-600"
                                                    style="border: 1px solid var(--tenant-primary); color: var(--tenant-primary);">
                                                Ubah Status
                                            </button>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400 italic">Final</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                <span class="material-symbols-outlined text-[40px] mb-2">report</span>
                                <p class="text-sm">Belum ada laporan</p>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>
