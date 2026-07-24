<?php

namespace App\Livewire\AdminDesa;

use App\Models\MapMarker;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'Peta',
    'breadcrumb' => 'Manajemen Peta',
    'subtitle' => 'Kelola marker peta interaktif',
    'breadcrumbIcon' => 'map',
])]
class MapMarkerManagement extends Component
{
    use WithPagination, StandardPagination;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $description = '';
    public string $category = 'fasilitas';
    public string $latitude = '';
    public string $longitude = '';
    public string $icon = '';
    public string $color = '';
    public bool $is_active = true;

    public string $filterCategory = '';

    public function updatedFilterCategory(): void
    {
        $this->resetPage();
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', 'string', 'in:rt_rw,sekolah,fasilitas,wisata,umkm,laporan'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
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
        $marker = MapMarker::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $marker->id;
        $this->name = $marker->name;
        $this->description = $marker->description ?? '';
        $this->category = $marker->category;
        $this->latitude = (string) $marker->latitude;
        $this->longitude = (string) $marker->longitude;
        $this->icon = $marker->icon ?? '';
        $this->color = $marker->color ?? '';
        $this->is_active = $marker->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $data = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'category' => $this->category,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'icon' => $this->icon ?: null,
            'color' => $this->color ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $marker = MapMarker::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);
            $marker->update($data);
        } else {
            $data['tenant_id'] = $tenant->id;
            MapMarker::withoutTenantScope()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', 'Marker berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        MapMarker::withoutTenantScope()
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
        $this->name = '';
        $this->description = '';
        $this->category = 'fasilitas';
        $this->latitude = '';
        $this->longitude = '';
        $this->icon = '';
        $this->color = '';
        $this->is_active = true;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $query = MapMarker::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('created_at');

        if ($this->filterCategory) {
            $query->where('category', $this->filterCategory);
        }

        $markers = $query->paginate($this->perPage);

        return view('livewire.admin-desa.map-marker-management', [
            'markers' => $markers,
        ]);
    }
}
