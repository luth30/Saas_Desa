<?php

namespace App\Services;

use App\Contracts\Services\DomainServiceInterface;
use App\DTOs\VerificationResult;
use App\Models\Tenant;
use App\Models\TenantDomain;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

class DomainService implements DomainServiceInterface
{
    /**
     * Default page size for the listAll() paginator. The Super Admin domain
     * management page is paginated, with a tenant-friendly default.
     */
    public const PER_PAGE = 20;

    /**
     * {@inheritDoc}
     */
    public function attach(Tenant $tenant, string $domain): TenantDomain
    {
        $normalized = $this->normalizeDomain($domain);

        if (! $this->isValidDomainFormat($normalized)) {
            throw new InvalidArgumentException(
                "Format domain tidak valid: {$domain}"
            );
        }

        if ($this->domainExists($normalized)) {
            throw new InvalidArgumentException(
                "Domain {$normalized} sudah digunakan."
            );
        }

        return TenantDomain::create([
            'tenant_id' => $tenant->id,
            'domain' => $normalized,
            'is_primary' => false,
            'dns_verified' => false,
            'ssl_active' => false,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    public function verify(TenantDomain $domain): VerificationResult
    {
        $expectedA = (string) config('domain.expected_a_record', '');
        $expectedCname = $this->normalizeDomain((string) config('domain.expected_cname', ''));

        try {
            $records = $this->lookupDns($domain->domain);
        } catch (\Throwable $e) {
            return new VerificationResult(
                verified: false,
                errorMessage: 'Gagal melakukan DNS lookup: ' . $e->getMessage(),
                foundRecords: null,
            );
        }

        $aRecords = $this->extractARecords($records);
        $cnameRecords = $this->extractCnameRecords($records);
        $foundRecords = [
            'A' => $aRecords,
            'CNAME' => $cnameRecords,
        ];

        $matchedA = $expectedA !== '' && in_array($expectedA, $aRecords, true);
        $matchedCname = $expectedCname !== '' && in_array($expectedCname, $cnameRecords, true);

        if ($matchedA || $matchedCname) {
            $domain->forceFill([
                'dns_verified' => true,
                'verified_at' => now(),
            ])->save();

            return new VerificationResult(
                verified: true,
                errorMessage: null,
                foundRecords: $foundRecords,
            );
        }

        return new VerificationResult(
            verified: false,
            errorMessage: $this->buildVerificationErrorMessage(
                $expectedA,
                $expectedCname,
                $aRecords,
                $cnameRecords,
            ),
            foundRecords: $foundRecords,
        );
    }

    /**
     * {@inheritDoc}
     */
    public function detach(TenantDomain $domain): void
    {
        // The TenantDomainObserver invalidates the resolution cache when the
        // record is deleted, so no extra cache work is needed here.
        $domain->delete();
    }

    /**
     * {@inheritDoc}
     */
    public function listAll(): LengthAwarePaginator
    {
        return TenantDomain::query()
            ->with('tenant')
            ->orderByDesc('created_at')
            ->paginate(self::PER_PAGE);
    }

    /**
     * Perform the live DNS lookup. Extracted so tests can override it without
     * relying on real network calls.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function lookupDns(string $domain): array
    {
        // dns_get_record returns false on failure; surface that as an empty
        // record set so callers receive a structured "not found" response.
        $records = @dns_get_record($domain, DNS_A | DNS_CNAME);

        return is_array($records) ? $records : [];
    }

    /**
     * Strict-ish format check that accepts only sensible hostnames. We avoid
     * `FILTER_VALIDATE_DOMAIN` because its behaviour around hyphens and TLDs
     * is unreliable across PHP versions.
     */
    private function isValidDomainFormat(string $domain): bool
    {
        $length = strlen($domain);

        if ($length < 4 || $length > 253) {
            return false;
        }

        // No leading/trailing dots, no consecutive dots.
        if (str_starts_with($domain, '.') || str_ends_with($domain, '.') || str_contains($domain, '..')) {
            return false;
        }

        return (bool) preg_match(
            '/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
            $domain,
        );
    }

    /**
     * Lowercase + trim and strip trailing DNS dots so comparisons are
     * deterministic regardless of how the user typed the hostname or how DNS
     * answers are formatted.
     */
    private function normalizeDomain(string $domain): string
    {
        return rtrim(strtolower(trim($domain)), '.');
    }

    /**
     * Uniqueness is enforced across both `tenants.domain` (the tenant's
     * primary domain) and `tenant_domains.domain` (additional custom
     * domains). Comparisons are case-insensitive.
     */
    private function domainExists(string $normalized): bool
    {
        $existsOnTenant = Tenant::query()
            ->whereRaw('LOWER(domain) = ?', [$normalized])
            ->exists();

        if ($existsOnTenant) {
            return true;
        }

        return TenantDomain::query()
            ->whereRaw('LOWER(domain) = ?', [$normalized])
            ->exists();
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, string>
     */
    private function extractARecords(array $records): array
    {
        $ips = [];
        foreach ($records as $record) {
            if (($record['type'] ?? null) === 'A' && isset($record['ip'])) {
                $ips[] = (string) $record['ip'];
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * @param  array<int, array<string, mixed>>  $records
     * @return array<int, string>
     */
    private function extractCnameRecords(array $records): array
    {
        $targets = [];
        foreach ($records as $record) {
            if (($record['type'] ?? null) === 'CNAME' && isset($record['target'])) {
                $targets[] = $this->normalizeDomain((string) $record['target']);
            }
        }

        return array_values(array_unique($targets));
    }

    /**
     * @param  array<int, string>  $aRecords
     * @param  array<int, string>  $cnameRecords
     */
    private function buildVerificationErrorMessage(
        string $expectedA,
        string $expectedCname,
        array $aRecords,
        array $cnameRecords,
    ): string {
        $messages = [];

        if ($expectedA !== '') {
            $messages[] = empty($aRecords)
                ? "A record belum dikonfigurasi (harus menunjuk ke {$expectedA})."
                : "A record menunjuk ke " . implode(', ', $aRecords) . " — seharusnya {$expectedA}.";
        }

        if ($expectedCname !== '') {
            $messages[] = empty($cnameRecords)
                ? "CNAME record belum dikonfigurasi (harus menunjuk ke {$expectedCname})."
                : "CNAME record menunjuk ke " . implode(', ', $cnameRecords) . " — seharusnya {$expectedCname}.";
        }

        return empty($messages)
            ? 'Konfigurasi DNS untuk domain ini belum benar.'
            : implode(' ', $messages);
    }
}
