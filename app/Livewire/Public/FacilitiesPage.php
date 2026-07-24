<?php

namespace App\Livewire\Public;

use App\Models\Facility;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public', ['title' => 'Fasilitas Desa'])]
class FacilitiesPage extends Component
{
    public string $selectedType = '';
    public string $viewMode = 'list';

    /**
     * Available facility types for filtering.
     */
    public function getTypes(): array
    {
        return [
            'sekolah' => 'Sekolah',
            'puskesmas' => 'Puskesmas',
            'masjid' => 'Masjid',
            'kantor' => 'Kantor',
            'pasar' => 'Pasar',
        ];
    }

    public function filterType(string $type): void
    {
        $this->selectedType = $this->selectedType === $type ? '' : $type;
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $query = Facility::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name');

        if ($this->selectedType !== '') {
            $query->where('type', $this->selectedType);
        }

        $facilities = $query->get();

        return view('livewire.public.facilities-page', [
            'facilities' => $facilities,
            'types' => $this->getTypes(),
        ]);
    }
}
