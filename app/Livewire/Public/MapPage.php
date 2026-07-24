<?php

namespace App\Livewire\Public;

use App\Services\MapService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public', ['title' => 'Peta Desa'])]
class MapPage extends Component
{
    public string $selectedCategory = '';

    /**
     * When the selected category changes, dispatch a browser event
     * so the LeafletJS map can reload markers for the new filter.
     */
    public function updatedSelectedCategory(string $value): void
    {
        $this->dispatch('category-changed', category: $value);
    }

    /**
     * Get the categories available for filtering.
     */
    public function getCategories(): array
    {
        return MapService::SUPPORTED_CATEGORIES;
    }

    public function render(): View
    {
        return view('livewire.public.map-page');
    }
}
