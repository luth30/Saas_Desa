<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Tenant;
use App\Traits\StandardPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Tenant Desa list page (Requirements 14.1, 14.6).
 *
 * Shows every tenant in the platform, paginated 15 per page, with a top-bar
 * search that does a case-insensitive partial match on name / slug / domain.
 * The search term is bound to the URL (`?q=`) so deep links and page
 * refreshes preserve the active filter.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Tenant Desa',
    'breadcrumb' => 'Tenant Desa',
    'subtitle' => 'Kelola seluruh desa di platform',
    'breadcrumbIcon' => 'storefront',
])]
class TenantList extends Component
{
    use WithPagination, StandardPagination;

    /**
     * Bind to `?q=` so super admins can share filtered URLs. Empty string
     * is the default and is kept out of the query string.
     */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /**
     * Reset to page 1 whenever the search term changes so the user is not
     * left on a now-empty page after narrowing the result set.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Tenant::query()->orderByDesc('created_at');

        if (filled($this->search)) {
            $term = '%'.str($this->search)->lower().'%';

            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(slug) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(domain) LIKE ?', [$term]);
            });
        }

        $tenants = $query->paginate($this->perPage);

        return view('livewire.super-admin.tenant-list', [
            'tenants' => $tenants,
        ]);
    }
}
