<?php

namespace App\Livewire\Public;

use App\Models\Gallery;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public', ['title' => 'Galeri Desa'])]
class GalleryPage extends Component
{
    public string $selectedCategory = '';

    /**
     * Available gallery categories for filtering.
     */
    public function getCategories(): array
    {
        return [
            'umum' => 'Umum',
            'pembangunan' => 'Pembangunan',
            'kegiatan' => 'Kegiatan',
            'wisata' => 'Wisata',
            'budaya' => 'Budaya',
        ];
    }

    public function filterCategory(string $category): void
    {
        $this->selectedCategory = $this->selectedCategory === $category ? '' : $category;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $query = Gallery::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at');

        if ($this->selectedCategory !== '') {
            $query->where('category', $this->selectedCategory);
        }

        $galleries = $query->get();

        return view('livewire.public.gallery-page', [
            'galleries' => $galleries,
            'categories' => $this->getCategories(),
        ]);
    }
}
