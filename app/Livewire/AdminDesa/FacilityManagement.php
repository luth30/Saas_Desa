<?php

namespace App\Livewire\AdminDesa;

use App\Models\Facility;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'Fasilitas',
    'breadcrumb' => 'Manajemen Fasilitas',
    'subtitle' => 'Kelola fasilitas umum desa',
    'breadcrumbIcon' => 'location_city',
])]
class FacilityManagement extends Component
{
    use WithPagination, StandardPagination, WithFileUploads;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $description = '';
    public string $type = 'kesehatan';
    public string $address = '';
    public string $latitude = '';
    public string $longitude = '';
    public string $phone = '';
    public string $operating_hours_text = '';
    public $newImage = null;
    public string $existingImage = '';
    public bool $is_active = true;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'type' => ['required', 'string', 'in:kesehatan,pendidikan,ibadah,olahraga,pemerintahan,lainnya'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:20'],
            'operating_hours_text' => ['nullable', 'string', 'max:500'],
            'newImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120'],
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
        $facility = Facility::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $facility->id;
        $this->name = $facility->name;
        $this->description = $facility->description ?? '';
        $this->type = $facility->type;
        $this->address = $facility->address ?? '';
        $this->latitude = $facility->latitude ? (string) $facility->latitude : '';
        $this->longitude = $facility->longitude ? (string) $facility->longitude : '';
        $this->phone = $facility->phone ?? '';
        $this->operating_hours_text = is_array($facility->operating_hours)
            ? json_encode($facility->operating_hours, JSON_PRETTY_PRINT)
            : '';
        $this->existingImage = $facility->image ?? '';
        $this->is_active = $facility->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $operatingHours = null;
        if ($this->operating_hours_text) {
            $decoded = json_decode($this->operating_hours_text, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $operatingHours = $decoded;
            } else {
                $operatingHours = ['info' => $this->operating_hours_text];
            }
        }

        $imagePath = $this->existingImage ?: null;
        if ($this->newImage) {
            $imagePath = '/storage/' . $this->newImage->store('facilities/' . $tenant->id, 'public');
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'type' => $this->type,
            'address' => $this->address ?: null,
            'latitude' => $this->latitude !== '' ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== '' ? (float) $this->longitude : null,
            'phone' => $this->phone ?: null,
            'operating_hours' => $operatingHours,
            'image' => $imagePath,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $facility = Facility::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);

            // Delete old image if a new one is uploaded
            if ($this->newImage && $facility->image) {
                $oldPath = str_replace('/storage/', '', $facility->image);
                Storage::disk('public')->delete($oldPath);
            }

            $facility->update($data);
        } else {
            $data['tenant_id'] = $tenant->id;
            Facility::withoutTenantScope()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', 'Fasilitas berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        $facility = Facility::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if ($facility && $facility->image) {
            $oldPath = str_replace('/storage/', '', $facility->image);
            Storage::disk('public')->delete($oldPath);
        }

        $facility?->delete();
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
        $this->type = 'kesehatan';
        $this->address = '';
        $this->latitude = '';
        $this->longitude = '';
        $this->phone = '';
        $this->operating_hours_text = '';
        $this->newImage = null;
        $this->existingImage = '';
        $this->is_active = true;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $facilities = Facility::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderBy('type')
            ->orderBy('name')
            ->paginate($this->perPage);

        return view('livewire.admin-desa.facility-management', [
            'facilities' => $facilities,
        ]);
    }
}
