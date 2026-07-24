<?php

namespace App\Livewire\AdminDesa;

use App\Models\Umkm;
use App\Models\UmkmProduct;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'UMKM',
    'breadcrumb' => 'Manajemen UMKM',
    'subtitle' => 'Kelola UMKM dan produk desa',
    'breadcrumbIcon' => 'storefront',
])]
class UmkmManagement extends Component
{
    use WithPagination, StandardPagination, WithFileUploads;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $description = '';
    public string $owner_name = '';
    public string $phone = '';
    public string $category = 'makanan';
    public string $address = '';
    public $newLogo = null;
    public string $existingLogo = '';
    public bool $is_active = true;

    // Product form
    public bool $showProductForm = false;
    public ?int $productUmkmId = null;
    public ?int $editingProductId = null;
    public string $product_name = '';
    public string $product_description = '';
    public string $product_price = '';
    public $newProductImage = null;
    public string $existingProductImage = '';
    public bool $product_is_available = true;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'category' => ['required', 'string', 'in:makanan,kerajinan,jasa,pertanian,lainnya'],
            'address' => ['nullable', 'string', 'max:500'],
            'newLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120'],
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
        $umkm = Umkm::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $umkm->id;
        $this->name = $umkm->name;
        $this->description = $umkm->description ?? '';
        $this->owner_name = $umkm->owner_name;
        $this->phone = $umkm->phone;
        $this->category = $umkm->category;
        $this->address = $umkm->address ?? '';
        $this->existingLogo = $umkm->logo ?? '';
        $this->is_active = $umkm->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $logoPath = $this->existingLogo ?: null;
        if ($this->newLogo) {
            $logoPath = '/storage/' . $this->newLogo->store('umkm/' . $tenant->id, 'public');
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description ?: null,
            'owner_name' => $this->owner_name,
            'phone' => $this->phone,
            'category' => $this->category,
            'address' => $this->address ?: null,
            'logo' => $logoPath,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $umkm = Umkm::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);

            // Delete old logo if a new one is uploaded
            if ($this->newLogo && $umkm->logo) {
                $oldPath = str_replace('/storage/', '', $umkm->logo);
                Storage::disk('public')->delete($oldPath);
            }

            $umkm->update($data);
        } else {
            $data['tenant_id'] = $tenant->id;
            Umkm::withoutTenantScope()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', 'UMKM berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        $umkm = Umkm::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->first();

        if ($umkm && $umkm->logo) {
            $oldPath = str_replace('/storage/', '', $umkm->logo);
            Storage::disk('public')->delete($oldPath);
        }

        // Also delete product images
        if ($umkm) {
            $products = UmkmProduct::where('tenant_id', $tenant->id)
                ->where('umkm_id', $umkm->id)
                ->get();
            foreach ($products as $product) {
                if ($product->image) {
                    $oldPath = str_replace('/storage/', '', $product->image);
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        $umkm?->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    // Product management
    public function showProducts(int $umkmId): void
    {
        $this->productUmkmId = $umkmId;
        $this->showProductForm = false;
        $this->resetProductForm();
    }

    public function createProduct(): void
    {
        $this->resetProductForm();
        $this->showProductForm = true;
    }

    public function editProduct(int $id): void
    {
        $tenant = currentTenant();
        $product = UmkmProduct::where('tenant_id', $tenant->id)->findOrFail($id);

        $this->editingProductId = $product->id;
        $this->product_name = $product->name;
        $this->product_description = $product->description ?? '';
        $this->product_price = (string) $product->price;
        $this->existingProductImage = $product->image ?? '';
        $this->product_is_available = $product->is_available;
        $this->showProductForm = true;
    }

    public function saveProduct(): void
    {
        $this->validate([
            'product_name' => ['required', 'string', 'max:255'],
            'product_description' => ['nullable', 'string', 'max:1000'],
            'product_price' => ['required', 'numeric', 'min:0'],
            'newProductImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120'],
            'product_is_available' => ['boolean'],
        ]);

        $tenant = currentTenant();

        $imagePath = $this->existingProductImage ?: null;
        if ($this->newProductImage) {
            $imagePath = '/storage/' . $this->newProductImage->store('umkm/' . $tenant->id . '/products', 'public');
        }

        $data = [
            'name' => $this->product_name,
            'description' => $this->product_description ?: null,
            'price' => (float) $this->product_price,
            'image' => $imagePath,
            'is_available' => $this->product_is_available,
        ];

        if ($this->editingProductId) {
            $product = UmkmProduct::where('tenant_id', $tenant->id)->findOrFail($this->editingProductId);

            // Delete old product image if a new one is uploaded
            if ($this->newProductImage && $product->image) {
                $oldPath = str_replace('/storage/', '', $product->image);
                Storage::disk('public')->delete($oldPath);
            }

            $product->update($data);
        } else {
            $data['umkm_id'] = $this->productUmkmId;
            $data['tenant_id'] = $tenant->id;
            UmkmProduct::create($data);
        }

        $this->resetProductForm();
        $this->showProductForm = false;
        session()->flash('success', 'Produk berhasil disimpan.');
    }

    public function deleteProduct(int $id): void
    {
        $tenant = currentTenant();
        $product = UmkmProduct::where('tenant_id', $tenant->id)->where('id', $id)->first();

        if ($product && $product->image) {
            $oldPath = str_replace('/storage/', '', $product->image);
            Storage::disk('public')->delete($oldPath);
        }

        $product?->delete();
    }

    public function closeProducts(): void
    {
        $this->productUmkmId = null;
        $this->showProductForm = false;
        $this->resetProductForm();
    }

    public function cancelProduct(): void
    {
        $this->resetProductForm();
        $this->showProductForm = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->description = '';
        $this->owner_name = '';
        $this->phone = '';
        $this->category = 'makanan';
        $this->address = '';
        $this->newLogo = null;
        $this->existingLogo = '';
        $this->is_active = true;
    }

    private function resetProductForm(): void
    {
        $this->editingProductId = null;
        $this->product_name = '';
        $this->product_description = '';
        $this->product_price = '';
        $this->newProductImage = null;
        $this->existingProductImage = '';
        $this->product_is_available = true;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $umkms = Umkm::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->withCount('products')
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        $products = [];
        if ($this->productUmkmId) {
            $products = UmkmProduct::where('tenant_id', $tenant->id)
                ->where('umkm_id', $this->productUmkmId)
                ->orderByDesc('created_at')
                ->get();
        }

        return view('livewire.admin-desa.umkm-management', [
            'umkms' => $umkms,
            'products' => $products,
        ]);
    }
}
