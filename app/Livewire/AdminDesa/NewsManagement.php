<?php

namespace App\Livewire\AdminDesa;

use App\Models\News;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'Berita',
    'breadcrumb' => 'Manajemen Berita',
    'subtitle' => 'Kelola berita dan artikel desa',
    'breadcrumbIcon' => 'newspaper',
])]
class NewsManagement extends Component
{
    use WithPagination, StandardPagination, WithFileUploads;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $title = '';
    public string $excerpt = '';
    public string $content = '';
    public string $category = 'umum';
    public $newFeaturedImage = null;
    public string $existingFeaturedImage = '';

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'category' => ['required', 'string', 'in:umum,pembangunan,kesehatan,pendidikan,sosial'],
            'newFeaturedImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120'],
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
        $news = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $news->id;
        $this->title = $news->title;
        $this->excerpt = $news->excerpt ?? '';
        $this->content = $news->content;
        $this->category = $news->category;
        $this->existingFeaturedImage = $news->featured_image ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $isEditing = (bool) $this->editingId;

        $imagePath = $this->existingFeaturedImage ?: null;
        if ($this->newFeaturedImage) {
            $imagePath = '/storage/' . $this->newFeaturedImage->store('news/' . $tenant->id, 'public');
        }

        if ($this->editingId) {
            $news = News::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);

            // Delete old image if a new one is uploaded
            if ($this->newFeaturedImage && $news->featured_image) {
                $oldPath = str_replace('/storage/', '', $news->featured_image);
                Storage::disk('public')->delete($oldPath);
            }

            $news->update([
                'title' => $this->title,
                'slug' => Str::slug($this->title),
                'excerpt' => $this->excerpt ?: null,
                'content' => $this->content,
                'category' => $this->category,
                'featured_image' => $imagePath,
            ]);
        } else {
            News::withoutTenantScope()->create([
                'tenant_id' => $tenant->id,
                'author_id' => auth()->id(),
                'title' => $this->title,
                'slug' => Str::slug($this->title) . '-' . Str::random(5),
                'excerpt' => $this->excerpt ?: null,
                'content' => $this->content,
                'category' => $this->category,
                'featured_image' => $imagePath,
                'is_published' => false,
            ]);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', $isEditing ? 'Berita berhasil diperbarui.' : 'Berita berhasil dibuat.');
    }

    public function togglePublish(int $id): void
    {
        $tenant = currentTenant();
        $news = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        if ($news->is_published) {
            $news->update(['is_published' => false, 'published_at' => null]);
        } else {
            $news->update(['is_published' => true, 'published_at' => now()]);
        }
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        $news = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if ($news && $news->featured_image) {
            $oldPath = str_replace('/storage/', '', $news->featured_image);
            Storage::disk('public')->delete($oldPath);
        }

        $news?->delete();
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
        $this->excerpt = '';
        $this->content = '';
        $this->category = 'umum';
        $this->newFeaturedImage = null;
        $this->existingFeaturedImage = '';
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $news = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        return view('livewire.admin-desa.news-management', [
            'newsList' => $news,
        ]);
    }
}
