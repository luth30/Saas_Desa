<?php

namespace App\Traits;

/**
 * Enforces platform-wide pagination defaults and limits.
 *
 * Requirements 26.9 & 26.10:
 * - Default pagination: 20 items per page
 * - Maximum page size: 100 items per page
 * - When a client requests a page size exceeding 100, cap at 100
 *
 * Usage in Livewire components:
 *   use WithPagination, StandardPagination;
 *
 * The trait provides a $perPage property defaulting to 20 and a helper
 * method to resolve/cap arbitrary per-page values.
 */
trait StandardPagination
{
    /**
     * Platform-wide default items per page (Requirement 26.9).
     */
    public const PAGINATION_DEFAULT = 20;

    /**
     * Platform-wide maximum items per page (Requirement 26.10).
     */
    public const PAGINATION_MAX = 100;

    /**
     * Default per-page value for this component. Components may override
     * this property, but the resolved value will always be capped at
     * PAGINATION_MAX.
     */
    public int $perPage = self::PAGINATION_DEFAULT;

    /**
     * Resolve a per-page value, applying the platform default and cap.
     *
     * - null/0/negative → PAGINATION_DEFAULT (20)
     * - > PAGINATION_MAX → PAGINATION_MAX (100)
     * - otherwise → the requested value
     */
    public static function resolvePerPage(mixed $value = null): int
    {
        $perPage = (int) ($value ?: self::PAGINATION_DEFAULT);

        if ($perPage < 1) {
            return self::PAGINATION_DEFAULT;
        }

        return min($perPage, self::PAGINATION_MAX);
    }

    /**
     * Boot hook for Livewire: ensure perPage never exceeds the cap.
     * Called automatically by Livewire when the trait is used.
     */
    public function initializeStandardPagination(): void
    {
        $this->perPage = self::resolvePerPage($this->perPage);
    }
}
