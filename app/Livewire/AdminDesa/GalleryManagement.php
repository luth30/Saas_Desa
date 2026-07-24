<?php

namespace App\Livewire\AdminDesa;

use App\Models\Gallery;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'Galeri',
    'breadcrumb' => 'Manajemen Galeri',
    'subtitle' => 'Kelola galeri foto desa',
    'breadcrumbIcon' => 'photo_library',
])]
class GalleryManagement extends Component
{
    use WithPagination, StandardPagination, WithFileUploads;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $title = '';
    public string $description = '';
    public $newImage = null;
    public string $existingImage = '';
    public string $category = 'umum';
    public int $sort_order = 0;
    public bool $is_published = true;

    protected function rules(): array
    {
        $imageRule = $this->editingId
            ? ['nullable', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120']
            : ['required', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120'];

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'newImage' => $imageRule,
            'category' => ['required', 'string', 'in:umum,pembangunan,kegiatan,wisata,budaya'],
            'sort_order' => ['integer', 'min:0'],
            'is_published' => ['boolean'],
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
        $gallery = Gallery::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $gallery->id;
        $this->title = $gallery->title;
        $this->description = $gallery->description ?? '';
        $this->existingImage = $gallery->image ?? '';
        $this->category = $gallery->category;
        $this->sort_order = $gallery->sort_order;
        $this->is_published = $gallery->is_published;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $isEditing = (bool) $this->editingId;

        $imagePath = $this->existingImage;
        if ($this->newImage) {
            $imagePath = '/storage/' . $this->newImage->store('galleries/' . $tenant->id, 'public');
        }

        $data = [
            'title' => $this->title,
            'description' => $this->description ?: null,
            'image' => $imagePath,
            'category' => $this->category,
            'sort_order' => $this->sort_order,
            'is_published' => $this->is_published,
        ];

        if ($this->editingId) {
            $gallery = Gallery::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);

            // Delete old image if a new one is uploaded
            if ($this->newImage && $gallery->image) {
                $oldPath = str_replace('/storage/', '', $gallery->image);
                Storage::disk('public')->delete($oldPath);
            }

            $gallery->update($data);
        } else {
            $data['tenant_id'] = $tenant->id;
            Gallery::withoutTenantScope()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', $isEditing ? 'Galeri berhasil diperbarui.' : 'Galeri berhasil ditambahkan.');
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        $gallery = Gallery::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if ($gallery && $gallery->image) {
            $oldPath = str_replace('/storage/', '', $gallery->image);
            Storage::disk('public')->delete($oldPath);
        }

        $gallery?->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->description = '';
        $this->newImage = null;
        $this->existingImage = '';
        $this->category = 'umum';
        $this->sort_order = 0;
        $this->is_published = true;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $galleries = Gallery::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        return view('livewire.admin-desa.gallery-management', [
            'galleries' => $galleries,
        ]);
    }
}
