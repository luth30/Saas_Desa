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

    {{-- Header with Year Selector --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800" style="font-family: var(--font-display);">APBDes {{ $selectedYear }}</h2>
        <div class="flex items-center gap-3">
            <select wire:model.live="selectedYear"
                    class="px-4 py-2 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                @for($y = date('Y') + 1; $y >= date('Y') - 5; $y--)
                    <option value="{{ $y }}">{{ $y }}</option>
                @endfor
            </select>
            @if(!$budget)
                <button wire:click="createBudget"
                        class="px-4 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-2"
                        style="background-color: var(--tenant-primary);">
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Buat Anggaran
                </button>
            @endif
        </div>
    </div>

    {{-- Budget Form --}}
    @if($showBudgetForm)
        <div class="premium-card p-6 mb-6">
            <h3 class="text-lg font-semibold text-slate-800 mb-4" style="font-family: var(--font-display);">
                {{ $editingBudgetId ? 'Edit Anggaran' : 'Buat Anggaran Tahun ' . $selectedYear }}
            </h3>
            <form wire:submit="saveBudget" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Total Pendapatan (Rp)</label>
                        <input type="number" wire:model="total_income" step="0.01"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_income') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Total Belanja (Rp)</label>
                        <input type="number" wire:model="total_expense" step="0.01"
                               class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                        @error('total_expense') <span class="text-xs text-rose-600 mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" wire:model="budget_is_published" class="rounded border-slate-300">
                        <span class="text-sm text-slate-700">Publikasikan</span>
                    </label>
                </div>
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit"
                            class="px-5 py-2.5 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all"
                            style="background-color: var(--tenant-primary);">
                        Simpan
                    </button>
                    <button type="button" wire:click="cancelBudget"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition-all">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    @endif

    {{-- Budget Summary --}}
    @if($budget)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
            <div class="premium-card p-5">
                <p class="text-xs text-slate-500 font-medium mb-1">Pendapatan</p>
                <p class="text-lg font-bold text-emerald-600" style="font-family: var(--font-display);">
                    Rp {{ number_format($budget->total_income, 0, ',', '.') }}
                </p>
            </div>
            <div class="premium-card p-5">
                <p class="text-xs text-slate-500 font-medium mb-1">Belanja</p>
                <p class="text-lg font-bold text-rose-600" style="font-family: var(--font-display);">
                    Rp {{ number_format($budget->total_expense, 0, ',', '.') }}
                </p>
            </div>
            <div class="premium-card p-5">
                <p class="text-xs text-slate-500 font-medium mb-1">Saldo</p>
                @php $balance = $budget->total_income - $budget->total_expense; @endphp
                <p class="text-lg font-bold {{ $balance >= 0 ? 'text-blue-600' : 'text-rose-600' }}" style="font-family: var(--font-display);">
                    Rp {{ number_format($balance, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <div class="flex items-center justify-between mb-4">
            <button wire:click="editBudget({{ $budget->id }})"
                    class="text-sm font-medium hover:underline"
                    style="color: var(--tenant-primary);">
                Edit Anggaran
            </button>
        </div>

        {{-- Programs Section --}}
        <div class="premium-card p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-slate-800" style="font-family: var(--font-display);">Program</h3>
                <button wire:click="createProgram"
                        class="px-3 py-2 rounded-xl text-white text-sm font-semibold shadow-sm hover:-translate-y-0.5 transition-all flex items-center gap-1"
                        style="background-color: var(--tenant-primary);">
                    <span class="material-symbols-outlined text-[16px]">add</span>
                    Tambah Program
                </button>
            </div>

            {{-- Program Form --}}
            @if($showProgramForm)
                <div class="bg-slate-50 rounded-xl p-4 mb-4">
                    <form wire:submit="saveProgram" class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Program</label>
                                <input type="text" wire:model="program_name"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                                @error('program_name') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                                <select wire:model="program_status"
                                        class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                                    <option value="planned">Direncanakan</option>
                                    <option value="in_progress">Berjalan</option>
                                    <option value="completed">Selesai</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
                            <textarea wire:model="program_description" rows="2"
                                      class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm"></textarea>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Anggaran (Rp)</label>
                                <input type="number" wire:model="allocated_amount" step="0.01"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                                @error('allocated_amount') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Terpakai (Rp)</label>
                                <input type="number" wire:model="spent_amount" step="0.01"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-slate-700 mb-1">Progress (%)</label>
                                <input type="number" wire:model="progress_percentage" min="0" max="100"
                                       class="w-full px-3 py-2 rounded-lg border border-slate-200 focus:border-slate-400 focus:ring-2 focus:ring-slate-200 outline-none transition-all text-sm">
                                @error('progress_percentage') <span class="text-xs text-rose-600">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg text-white text-sm font-semibold transition-all"
                                    style="background-color: var(--tenant-primary);">
                                Simpan Program
                            </button>
                            <button type="button" wire:click="cancelProgram"
                                    class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 text-sm font-medium hover:bg-slate-50 transition-all">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Programs List --}}
            @if(is_countable($programs) && count($programs) > 0)
                <div class="space-y-3">
                    @foreach($programs as $program)
                        <div class="p-4 rounded-xl border border-slate-100 hover:border-slate-200 transition-colors">
                            <div class="flex items-center justify-between mb-2">
                                <h4 class="font-medium text-slate-800">{{ $program->name }}</h4>
                                <div class="flex items-center gap-1">
                                    @php
                                        $pStatusColors = [
                                            'planned' => 'bg-slate-50 text-slate-600 border-slate-200',
                                            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200',
                                            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        ];
                                        $pStatusLabels = [
                                            'planned' => 'Direncanakan',
                                            'in_progress' => 'Berjalan',
                                            'completed' => 'Selesai',
                                        ];
                                    @endphp
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium border {{ $pStatusColors[$program->status] ?? '' }}">
                                        {{ $pStatusLabels[$program->status] ?? $program->status }}
                                    </span>
                                    <button wire:click="editProgram({{ $program->id }})"
                                            class="p-1 rounded hover:bg-slate-100 text-slate-500 hover:text-slate-700 transition-colors">
                                        <span class="material-symbols-outlined text-[16px]">edit</span>
                                    </button>
                                    <button wire:click="deleteProgram({{ $program->id }})"
                                            wire:confirm="Yakin ingin menghapus program ini?"
                                            class="p-1 rounded hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                        <span class="material-symbols-outlined text-[16px]">delete</span>
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center gap-4 text-xs text-slate-500 mb-2">
                                <span>Anggaran: Rp {{ number_format($program->allocated_amount, 0, ',', '.') }}</span>
                                <span>Terpakai: Rp {{ number_format($program->spent_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-2">
                                <div class="h-2 rounded-full transition-all"
                                     style="width: {{ min(100, $program->progress_percentage) }}%; background-color: var(--tenant-primary);"></div>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">{{ $program->progress_percentage }}% selesai</p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 text-slate-400">
                    <span class="material-symbols-outlined text-[40px] mb-2">assignment</span>
                    <p class="text-sm">Belum ada program untuk tahun ini</p>
                </div>
            @endif
        </div>
    @else
        <div class="premium-card p-8 text-center">
            <span class="material-symbols-outlined text-[48px] text-slate-300 mb-3">account_balance</span>
            <p class="text-slate-500 text-sm">Belum ada data anggaran untuk tahun {{ $selectedYear }}</p>
            <p class="text-slate-400 text-xs mt-1">Klik "Buat Anggaran" untuk memulai</p>
        </div>
    @endif
</div>
