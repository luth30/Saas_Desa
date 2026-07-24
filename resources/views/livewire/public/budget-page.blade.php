<div>
    {{-- Page Header with Year Filter --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 py-20 lg:py-28">
        {{-- Background decorative elements --}}
        <div class="absolute inset-0 opacity-10">
            <div class="absolute top-0 left-1/4 w-96 h-96 rounded-full bg-[var(--primary-color)] blur-3xl"></div>
            <div class="absolute bottom-0 right-1/4 w-72 h-72 rounded-full bg-[var(--secondary-color)] blur-3xl"></div>
        </div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
                <div>
                    <h1 class="text-4xl md:text-5xl font-bold text-white font-display">
                        Transparansi APBDes
                    </h1>
                    <p class="mt-3 text-lg text-slate-300">
                        Anggaran Pendapatan dan Belanja Desa {{ $selectedYear }}
                    </p>
                </div>

                {{-- Year Filter --}}
                @if(count($availableYears) > 1)
                    <div class="shrink-0">
                        <select
                            wire:model.live="selectedYear"
                            class="block w-full sm:w-auto rounded-xl border-white/20 bg-white/10 backdrop-blur-sm px-5 py-3 text-sm font-medium text-white shadow-sm focus:border-[var(--primary-color)] focus:ring-[var(--primary-color)] appearance-none cursor-pointer"
                        >
                            @foreach($availableYears as $year)
                                <option value="{{ $year }}" class="text-gray-900">Tahun {{ $year }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Main Content --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16 space-y-12 lg:space-y-16">

        @if($summary['total_income'] <= 0 && $summary['total_expense'] <= 0 && $programs->isEmpty())
            {{-- Empty State --}}
            @include('components.public.empty-state', [
                'icon' => 'account_balance',
                'title' => 'Data APBDes Belum Tersedia',
                'message' => 'Data anggaran untuk tahun ' . $selectedYear . ' belum dipublikasikan. Silakan cek kembali nanti atau pilih tahun lain.',
            ])
        @else
            {{-- Summary Infographic Cards with Animated Counters --}}
            <section class="scroll-reveal" x-data="scrollReveal" x-bind="trigger">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    {{-- Total Anggaran --}}
                    <div class="glass-panel rounded-2xl p-6 transition-all duration-300 hover:scale-105 hover:shadow-xl">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center" style="background-color: color-mix(in srgb, var(--primary-color) 15%, transparent);">
                                <span class="material-symbols-outlined text-2xl" style="color: var(--primary-color);">account_balance</span>
                            </div>
                            <span class="text-sm font-medium text-gray-500">Total Anggaran</span>
                        </div>
                        <div x-data="counter" data-target="{{ $summary['total_income'] }}" data-prefix="Rp ">
                            <span x-text="display" class="text-2xl lg:text-3xl font-bold text-gray-900 font-display">0</span>
                        </div>
                    </div>

                    {{-- Total Belanja --}}
                    <div class="glass-panel rounded-2xl p-6 transition-all duration-300 hover:scale-105 hover:shadow-xl">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-12 h-12 rounded-xl bg-rose-50 flex items-center justify-center">
                                <span class="material-symbols-outlined text-2xl text-rose-600">trending_down</span>
                            </div>
                            <span class="text-sm font-medium text-gray-500">Total Belanja</span>
                        </div>
                        <div x-data="counter" data-target="{{ $summary['total_expense'] }}" data-prefix="Rp ">
                            <span x-text="display" class="text-2xl lg:text-3xl font-bold text-gray-900 font-display">0</span>
                        </div>
                    </div>

                    {{-- Sisa Anggaran --}}
                    <div class="glass-panel rounded-2xl p-6 transition-all duration-300 hover:scale-105 hover:shadow-xl">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-12 h-12 rounded-xl bg-blue-50 flex items-center justify-center">
                                <span class="material-symbols-outlined text-2xl text-blue-600">savings</span>
                            </div>
                            <span class="text-sm font-medium text-gray-500">Sisa Anggaran</span>
                        </div>
                        <div x-data="counter" data-target="{{ $summary['balance'] }}" data-prefix="Rp ">
                            <span x-text="display" class="text-2xl lg:text-3xl font-bold {{ $summary['balance'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-display">0</span>
                        </div>
                    </div>

                    {{-- Realisasi --}}
                    <div class="glass-panel rounded-2xl p-6 transition-all duration-300 hover:scale-105 hover:shadow-xl">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="w-12 h-12 rounded-xl bg-emerald-50 flex items-center justify-center">
                                <span class="material-symbols-outlined text-2xl text-emerald-600">speed</span>
                            </div>
                            <span class="text-sm font-medium text-gray-500">Realisasi</span>
                        </div>
                        <div x-data="counter" data-target="{{ $summary['completion_rate'] }}" data-suffix="%">
                            <span x-text="display" class="text-2xl lg:text-3xl font-bold text-gray-900 font-display">0</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500">{{ $summary['program_count'] }} program</p>
                    </div>
                </div>
            </section>

            {{-- Overall Progress Bar --}}
            <section>
                @include('components.public.progress-bar', [
                    'percentage' => $summary['completion_rate'],
                    'label' => 'Tingkat Realisasi Keseluruhan',
                    'color' => $summary['completion_rate'] >= 75 ? 'green' : ($summary['completion_rate'] >= 40 ? 'yellow' : 'red'),
                ])
            </section>

            {{-- Program List with Progress Bars --}}
            <section>
                @include('components.public.section-heading', [
                    'title' => 'Program Anggaran',
                    'subtitle' => 'Daftar program dan realisasi anggaran tahun ' . $selectedYear,
                    'align' => 'left',
                ])

                @if($programs->isEmpty())
                    @include('components.public.empty-state', [
                        'icon' => 'folder_open',
                        'title' => 'Belum Ada Program',
                        'message' => 'Belum ada program anggaran yang terdaftar untuk tahun ' . $selectedYear . '.',
                    ])
                @else
                    <div class="space-y-4">
                        @foreach($programs as $program)
                            @php
                                $progressPct = min(100, max(0, (float) $program->progress_percentage));
                                $progressColor = $progressPct >= 75 ? 'green' : ($progressPct >= 40 ? 'yellow' : 'red');

                                $statusLabels = [
                                    'planned' => 'Direncanakan',
                                    'in_progress' => 'Berjalan',
                                    'completed' => 'Selesai',
                                ];
                                $statusBadgeColors = [
                                    'planned' => 'bg-slate-100 text-slate-700',
                                    'in_progress' => 'bg-amber-100 text-amber-700',
                                    'completed' => 'bg-emerald-100 text-emerald-700',
                                ];
                                $statusLabel = $statusLabels[$program->status] ?? 'Direncanakan';
                                $statusBadge = $statusBadgeColors[$program->status] ?? 'bg-slate-100 text-slate-700';
                            @endphp

                            <div class="premium-card rounded-2xl p-6 transition-all duration-300 hover:shadow-lg">
                                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-4">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h4 class="text-base font-semibold text-gray-900 font-display">{{ $program->name }}</h4>
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusBadge }}">
                                                {{ $statusLabel }}
                                            </span>
                                        </div>
                                        @if($program->description)
                                            <p class="mt-1 text-sm text-gray-500">{{ $program->description }}</p>
                                        @endif
                                    </div>
                                    <div class="text-left sm:text-right shrink-0">
                                        <p class="text-base font-bold text-gray-900">Rp {{ number_format($program->allocated_amount, 0, ',', '.') }}</p>
                                        <p class="text-xs text-gray-500">Terpakai: Rp {{ number_format($program->spent_amount, 0, ',', '.') }}</p>
                                    </div>
                                </div>

                                {{-- Progress Bar --}}
                                @include('components.public.progress-bar', [
                                    'percentage' => $program->progress_percentage,
                                    'label' => 'Realisasi',
                                    'color' => $progressColor,
                                ])
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Timeline Visualization --}}
            @if($timeline->isNotEmpty())
                <section>
                    @include('components.public.section-heading', [
                        'title' => 'Timeline Kegiatan',
                        'subtitle' => 'Kronologi pelaksanaan program anggaran desa',
                        'align' => 'left',
                    ])

                    <div class="mt-8">
                        @foreach($timeline as $item)
                            @php
                                $timelineStatus = match($item->status) {
                                    'completed' => 'completed',
                                    'in_progress' => 'in_progress',
                                    default => 'pending',
                                };
                                $timelineDate = $item->start_date ? $item->start_date->translatedFormat('F Y') : 'Belum dijadwalkan';
                                $timelineDesc = $item->description ?? 'Alokasi: Rp ' . number_format($item->allocated_amount, 0, ',', '.');
                            @endphp

                            @include('components.public.timeline-item', [
                                'title' => $item->name,
                                'date' => $timelineDate,
                                'description' => $timelineDesc,
                                'status' => $timelineStatus,
                            ])
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Chart Section --}}
            @php
                $hasIncomeData = !empty($incomeBreakdown);
                $hasExpenseData = !empty($expenseBreakdown);
            @endphp

            @if($hasIncomeData || $hasExpenseData)
                <section>
                    @include('components.public.section-heading', [
                        'title' => 'Rincian Anggaran',
                        'subtitle' => 'Komposisi pendapatan dan belanja desa',
                        'align' => 'left',
                    ])

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {{-- Income Breakdown Chart --}}
                        @if($hasIncomeData)
                            <div class="premium-card rounded-2xl p-6">
                                <h3 class="text-lg font-semibold text-gray-900 font-display mb-4">Rincian Pendapatan</h3>
                                <div class="relative" style="height: 280px;">
                                    <canvas id="incomeChart"></canvas>
                                </div>
                            </div>
                        @endif

                        {{-- Expense Breakdown Chart --}}
                        @if($hasExpenseData)
                            <div class="premium-card rounded-2xl p-6">
                                <h3 class="text-lg font-semibold text-gray-900 font-display mb-4">Rincian Belanja</h3>
                                <div class="relative" style="height: 280px;">
                                    <canvas id="expenseChart"></canvas>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            @elseif($summary['total_income'] > 0 || $summary['total_expense'] > 0)
                {{-- Fallback: simple income vs expense bar chart --}}
                <section>
                    <div class="premium-card rounded-2xl p-6">
                        <h3 class="text-lg font-semibold text-gray-900 font-display mb-4">Perbandingan Pendapatan & Belanja</h3>
                        <div class="relative" style="height: 280px;">
                            <canvas id="comparisonChart"></canvas>
                        </div>
                    </div>
                </section>
            @endif
        @endif
    </div>

    {{-- Chart.js CDN and initialization --}}
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('livewire:navigated', initBudgetCharts);
        document.addEventListener('DOMContentLoaded', initBudgetCharts);

        function initBudgetCharts() {
            const chartColors = [
                '#10b981', '#3b82f6', '#f59e0b', '#ef4444', '#8b5cf6',
                '#06b6d4', '#ec4899', '#14b8a6', '#f97316', '#6366f1'
            ];

            @php
                $hasIncomeData = !empty($incomeBreakdown);
                $hasExpenseData = !empty($expenseBreakdown);
            @endphp

            @if($hasIncomeData)
            (function() {
                const canvas = document.getElementById('incomeChart');
                if (!canvas) return;

                const existingChart = Chart.getChart(canvas);
                if (existingChart) existingChart.destroy();

                const incomeData = {!! json_encode($incomeBreakdown) !!};
                const labels = Object.keys(incomeData);
                const values = Object.values(incomeData);

                new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values,
                            backgroundColor: chartColors.slice(0, labels.length),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 16,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    font: { size: 12, family: 'Inter' }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const value = context.parsed;
                                        return context.label + ': Rp ' + value.toLocaleString('id-ID');
                                    }
                                }
                            }
                        }
                    }
                });
            })();
            @endif

            @if($hasExpenseData)
            (function() {
                const canvas = document.getElementById('expenseChart');
                if (!canvas) return;

                const existingChart = Chart.getChart(canvas);
                if (existingChart) existingChart.destroy();

                const expenseData = {!! json_encode($expenseBreakdown) !!};
                const labels = Object.keys(expenseData);
                const values = Object.values(expenseData);

                new Chart(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values,
                            backgroundColor: chartColors.slice(0, labels.length),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    padding: 16,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    font: { size: 12, family: 'Inter' }
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const value = context.parsed;
                                        return context.label + ': Rp ' + value.toLocaleString('id-ID');
                                    }
                                }
                            }
                        }
                    }
                });
            })();
            @endif

            @if(!$hasIncomeData && !$hasExpenseData && ($summary['total_income'] > 0 || $summary['total_expense'] > 0))
            (function() {
                const canvas = document.getElementById('comparisonChart');
                if (!canvas) return;

                const existingChart = Chart.getChart(canvas);
                if (existingChart) existingChart.destroy();

                new Chart(canvas, {
                    type: 'bar',
                    data: {
                        labels: ['Pendapatan', 'Belanja'],
                        datasets: [{
                            data: [{{ $summary['total_income'] }}, {{ $summary['total_expense'] }}],
                            backgroundColor: ['#10b981', '#ef4444'],
                            borderRadius: 8,
                            borderSkipped: false
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        if (value >= 1000000000) return 'Rp ' + (value / 1000000000).toFixed(1) + 'M';
                                        if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'Jt';
                                        if (value >= 1000) return 'Rp ' + (value / 1000).toFixed(0) + 'Rb';
                                        return 'Rp ' + value;
                                    },
                                    font: { size: 11, family: 'Inter' }
                                },
                                grid: { color: 'rgba(0,0,0,0.04)' }
                            },
                            x: {
                                ticks: { font: { size: 12, family: 'Inter', weight: '500' } },
                                grid: { display: false }
                            }
                        }
                    }
                });
            })();
            @endif
        }
    </script>
    @endpush
</div>
