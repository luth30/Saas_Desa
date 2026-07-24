<?php

namespace App\Contracts\Services;

use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UmkmServiceInterface
{
    /**
     * Return paginated, available products belonging to active UMKMs of the
     * given tenant. Optionally filtered by UMKM category.
     */
    public function getByTenant(Tenant $tenant, ?string $category = null, int $perPage = 20): LengthAwarePaginator;

    /**
     * Create a new UMKM record under the given tenant.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(Tenant $tenant, array $data): Umkm;

    /**
     * Update the given UMKM record with the provided attributes.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Umkm $umkm, array $data): Umkm;

    /**
     * Return the available products of the given UMKM.
     *
     * @return Collection<int, UmkmProduct>
     */
    public function getProducts(Umkm $umkm): Collection;

    /**
     * Create a new product under the given UMKM.
     *
     * @param  array<string, mixed>  $data
     */
    public function createProduct(Umkm $umkm, array $data): UmkmProduct;

    /**
     * Generate a wa.me link with a pre-filled message for the given product,
     * or null if the UMKM phone number is too short to be considered valid.
     */
    public function generateWhatsAppLink(UmkmProduct $product): ?string;
}
