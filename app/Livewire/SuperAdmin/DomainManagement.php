<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\DomainServiceInterface;
use App\DTOs\VerificationResult;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Super Admin Domain Management page (Requirements 15.1–15.5).
 *
 * Renders the list of tenant domains, lets a Super_Admin attach a new
 * custom domain to a tenant, runs a live DNS verification (delegated to
 * DomainService), and surfaces the resulting state (DNS verified, SSL
 * active) via status badges. The component is a thin presentation layer:
 * all validation, normalization, uniqueness, and DNS lookup logic lives
 * in DomainService so it stays consistent with the interface contract.
 */
#[Layout('layouts.super-admin', [
    'title' => 'Manajemen Domain',
    'breadcrumb' => 'Manajemen Domain',
    'subtitle' => 'Atur custom domain dan verifikasi DNS per tenant',
    'breadcrumbIcon' => 'language',
])]
class DomainManagement extends Component
{
    use WithPagination, StandardPagination;

    /** Selected tenant for the new domain in the add modal. */
    public ?int $tenantId = null;

    /** New domain input bound to the add modal text field. */
    public string $newDomain = '';

    /** Controls visibility of the "Tambah Domain" modal. */
    public bool $showAddModal = false;

    /**
     * ID of the domain currently being verified (used to render a loading
     * indicator on the matching row). Null when no verification is in
     * flight.
     */
    public ?int $verifying = null;

    /**
     * Last verification outcome by domain id. Stored as a small array so
     * Livewire can serialize it across requests:
     *   [domainId => ['verified' => bool, 'message' => string|null,
     *                  'foundRecords' => array|null]]
     *
     * @var array<int, array<string, mixed>>
     */
    public array $verificationResults = [];

    /** Reset pagination when the modal opens to keep things predictable. */
    public function openAddModal(): void
    {
        $this->resetErrorBag();
        $this->reset('newDomain', 'tenantId');
        $this->showAddModal = true;
    }

    public function closeAddModal(): void
    {
        $this->showAddModal = false;
        $this->resetErrorBag();
    }

    /**
     * Attach a new custom domain to the selected tenant. Format and
     * uniqueness validation lives in DomainService::attach() and surfaces
     * here as an InvalidArgumentException.
     */
    public function addDomain(DomainServiceInterface $domainService): void
    {
        // Lightweight Livewire-level validation; DomainService re-validates
        // the domain string itself (Requirement 15.2).
        $this->validate([
            'tenantId' => ['required', 'integer', 'exists:tenants,id'],
            'newDomain' => ['required', 'string', 'max:253'],
        ], [], [
            'tenantId' => 'tenant',
            'newDomain' => 'domain',
        ]);

        $tenant = Tenant::query()->findOrFail($this->tenantId);

        try {
            $domainService->attach($tenant, $this->newDomain);
        } catch (InvalidArgumentException $e) {
            $this->addError('newDomain', $e->getMessage());

            return;
        }

        $this->reset('newDomain', 'tenantId');
        $this->showAddModal = false;
        $this->resetPage();

        session()->flash('domain-status', 'Domain berhasil ditambahkan. Lakukan verifikasi DNS untuk mengaktifkannya.');
    }

    /**
     * Trigger a live DNS verification for the given domain. The result is
     * persisted by DomainService when verification succeeds; we keep the
     * raw response in component state so the UI can show the precise A /
     * CNAME records observed.
     */
    public function verify(int $domainId, DomainServiceInterface $domainService): void
    {
        $domain = TenantDomain::query()->findOrFail($domainId);

        $this->verifying = $domainId;

        try {
            $result = $domainService->verify($domain);
        } finally {
            $this->verifying = null;
        }

        $this->verificationResults[$domainId] = $this->serializeResult($result);
    }

    /**
     * Detach (delete) the given domain. The TenantDomain observer is
     * responsible for clearing any cached resolution entries.
     */
    public function detach(int $domainId, DomainServiceInterface $domainService): void
    {
        $domain = TenantDomain::query()->findOrFail($domainId);

        $domainService->detach($domain);

        unset($this->verificationResults[$domainId]);

        // Snap back to the first page if the current page just became empty.
        $this->resetPage();

        session()->flash('domain-status', 'Domain berhasil dihapus.');
    }

    public function render(): View
    {
        $domains = TenantDomain::query()
            ->with('tenant')
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        $tenants = Tenant::query()
            ->orderBy('name')
            ->get(['id', 'name', 'domain']);

        return view('livewire.super-admin.domain-management', [
            'domains' => $domains,
            'tenants' => $tenants,
            'expectedARecord' => (string) config('domain.expected_a_record'),
            'expectedCname' => (string) config('domain.expected_cname'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeResult(VerificationResult $result): array
    {
        return [
            'verified' => $result->verified,
            'message' => $result->errorMessage,
            'foundRecords' => $result->foundRecords,
        ];
    }
}
