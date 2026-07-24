<?php

namespace App\Services;

use App\Contracts\Services\UmkmServiceInterface;
use App\Models\Tenant;
use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Scopes\TenantScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UmkmService implements UmkmServiceInterface
{
    /**
     * Categories supported by the marketplace (per Requirement 9.5).
     *
     * @var array<int, string>
     */
    public const SUPPORTED_CATEGORIES = [
        'makanan',
        'kerajinan',
        'jasa',
        'pertanian',
        'lainnya',
    ];

    /**
     * Minimum number of digits required after normalization for a phone
     * number to be considered usable for a WhatsApp link
     * (per Requirement 9.4).
     */
    public const MIN_PHONE_DIGITS = 8;

    /**
     * Default page size (Requirement 26.9).
     */
    public const DEFAULT_PER_PAGE = 20;

    /**
     * Maximum page size (Requirement 26.10).
     */
    public const MAX_PER_PAGE = 100;

    /**
     * {@inheritDoc}
     *
     * Joins `umkms` and filters to active UMKMs with available products
     * belonging to the given tenant, ordered by product creation date
     * descending. Per Requirement 9.1.
     */
    public function getByTenant(Tenant $tenant, ?string $category = null, int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        $query = UmkmProduct::query()
            ->withoutGlobalScope(TenantScope::class)
            ->join('umkms', 'umkm_products.umkm_id', '=', 'umkms.id')
            ->where('umkm_products.tenant_id', $tenant->id)
            ->where('umkms.is_active', true)
            ->where('umkm_products.is_available', true)
            ->select('umkm_products.*')
            ->orderBy('umkm_products.created_at', 'desc');

        if ($category !== null) {
            $query->where('umkms.category', $category);
        }

        return $query->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function create(Tenant $tenant, array $data): Umkm
    {
        $data['tenant_id'] = $tenant->id;

        return Umkm::create($data);
    }

    /**
     * {@inheritDoc}
     */
    public function update(Umkm $umkm, array $data): Umkm
    {
        $umkm->fill($data);
        $umkm->save();

        return $umkm;
    }

    /**
     * {@inheritDoc}
     */
    public function getProducts(Umkm $umkm): Collection
    {
        return $umkm->products()
            ->withoutGlobalScope(TenantScope::class)
            ->where('is_available', true)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * {@inheritDoc}
     *
     * The product is associated with the UMKM and inherits the UMKM's
     * tenant_id explicitly so the BelongsToTenant trait does not require an
     * active tenant context.
     */
    public function createProduct(Umkm $umkm, array $data): UmkmProduct
    {
        $data['umkm_id'] = $umkm->id;
        $data['tenant_id'] = $umkm->tenant_id;

        return UmkmProduct::create($data);
    }

    /**
     * {@inheritDoc}
     *
     * Generates a `https://wa.me/{normalized_phone}?text={message}` link.
     * Returns null when the UMKM's phone number is missing or has fewer than
     * 8 digits after normalization (Requirement 9.4).
     */
    public function generateWhatsAppLink(UmkmProduct $product): ?string
    {
        $umkm = $product->umkm()
            ->withoutGlobalScope(TenantScope::class)
            ->first();

        if ($umkm === null) {
            return null;
        }

        $phone = self::normalizePhone((string) $umkm->phone);

        if (strlen($phone) < self::MIN_PHONE_DIGITS) {
            return null;
        }

        $message = sprintf(
            'Halo, saya tertarik dengan %s (%s). Apakah masih tersedia?',
            $product->name,
            self::formatRupiah((float) $product->price)
        );

        return 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
    }

    /**
     * Normalize a phone number for WhatsApp links per Requirement 9.3:
     *
     * 1. Strip every non-numeric character.
     * 2. If the result starts with "0", replace that leading zero with "62".
     * 3. Numbers already starting with "62" are left untouched.
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Format a numeric price using Indonesian rupiah conventions
     * (e.g. 100000 -> "Rp 100.000").
     */
    private static function formatRupiah(float $amount): string
    {
        return 'Rp ' . number_format($amount, 0, ',', '.');
    }
}
