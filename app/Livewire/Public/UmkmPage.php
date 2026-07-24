<?php

namespace App\Livewire\Public;

use App\Contracts\Services\UmkmServiceInterface;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Scopes\TenantScope;
use App\Services\UmkmService;
use App\Traits\StandardPagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class UmkmPage extends Component
{
    use WithPagination, StandardPagination;

    #[Url(as: 'kategori')]
    public string $category = '';

    /**
     * Supported UMKM categories for the filter dropdown.
     */
    public array $categories = UmkmService::SUPPORTED_CATEGORIES;

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    /**
     * Generate a WhatsApp link for the given product.
     */
    public function getWhatsAppLink(int $productId): ?string
    {
        $product = UmkmProduct::find($productId);

        if (! $product) {
            return null;
        }

        $umkmService = app(UmkmServiceInterface::class);

        return $umkmService->generateWhatsAppLink($product);
    }

    public function render()
    {
        $tenant = currentTenant();

        $umkms = null;

        if ($tenant) {
            $query = Umkm::query()
                ->withoutGlobalScope(TenantScope::class)
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->with(['products' => function ($q) {
                    $q->withoutGlobalScope(TenantScope::class)
                      ->where('is_available', true)
                      ->orderBy('created_at', 'desc');
                }])
                ->orderBy('name', 'asc');

            if ($this->category !== '') {
                $query->where('category', $this->category);
            }

            $umkms = $query->paginate($this->perPage);
        }

        return view('livewire.public.umkm-page', [
            'umkms' => $umkms,
        ])->layout('layouts.public', ['title' => 'UMKM Marketplace - ' . ($tenant?->name ?? 'Desa')]);
    }
}
