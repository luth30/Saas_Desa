<?php

namespace App\DTOs;

/**
 * Outcome of a DNS verification attempt for a tenant custom domain.
 *
 * - `verified` is true when one of the platform's expected DNS records was
 *   observed for the domain.
 * - `errorMessage` describes the problem when verification fails; null on
 *   success.
 * - `foundRecords` captures the records that were observed during the
 *   lookup, keyed by record type (e.g. `['A' => [...], 'CNAME' => [...]]`).
 *   It can be null when the lookup itself failed before producing results.
 */
final class VerificationResult
{
    /**
     * @param  array<string, array<int, string>>|null  $foundRecords
     */
    public function __construct(
        public readonly bool $verified,
        public readonly ?string $errorMessage = null,
        public readonly ?array $foundRecords = null,
    ) {
    }
}
