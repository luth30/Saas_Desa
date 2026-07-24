<?php

namespace App\Livewire\AdminDesa;

use App\Models\VillageStatistic;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin-desa', [
    'title' => 'Statistik Desa',
    'breadcrumb' => 'Statistik Desa',
    'subtitle' => 'Kelola data statistik kependudukan desa',
    'breadcrumbIcon' => 'bar_chart',
])]
class VillageStatisticsManagement extends Component
{
    public int $selectedYear;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $total_population = '';
    public string $total_families = '';
    public string $total_rt = '';
    public string $total_rw = '';
    public string $total_umkm = '';

    public function mount(): void
    {
        $this->selectedYear = (int) date('Y');
    }

    protected function rules(): array
    {
        return [
            'total_population' => ['required', 'integer', 'min:0'],
            'total_families' => ['required', 'integer', 'min:0'],
            'total_rt' => ['required', 'integer', 'min:0'],
            'total_rw' => ['required', 'integer', 'min:0'],
            'total_umkm' => ['required', 'integer', 'min:0'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $tenant = currentTenant();
        $stat = VillageStatistic::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $stat->id;
        $this->total_population = (string) $stat->total_population;
        $this->total_families = (string) $stat->total_families;
        $this->total_rt = (string) $stat->total_rt;
        $this->total_rw = (string) $stat->total_rw;
        $this->total_umkm = (string) $stat->total_umkm;
        $this->selectedYear = $stat->year;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $data = [
            'total_population' => (int) $this->total_population,
            'total_families' => (int) $this->total_families,
            'total_rt' => (int) $this->total_rt,
            'total_rw' => (int) $this->total_rw,
            'total_umkm' => (int) $this->total_umkm,
        ];

        if ($this->editingId) {
            $stat = VillageStatistic::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);
            $stat->update($data);
        } else {
            // Check if stat for this year already exists
            $existing = VillageStatistic::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->where('year', $this->selectedYear)
                ->first();

            if ($existing) {
                $existing->update($data);
            } else {
                $data['tenant_id'] = $tenant->id;
                $data['year'] = $this->selectedYear;
                VillageStatistic::withoutTenantScope()->create($data);
            }
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', 'Data statistik desa berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        VillageStatistic::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->total_population = '';
        $this->total_families = '';
        $this->total_rt = '';
        $this->total_rw = '';
        $this->total_umkm = '';
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $statistics = VillageStatistic::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('year')
            ->get();

        $currentStat = VillageStatistic::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('year', $this->selectedYear)
            ->first();

        return view('livewire.admin-desa.village-statistics-management', [
            'statistics' => $statistics,
            'currentStat' => $currentStat,
        ]);
    }
}
