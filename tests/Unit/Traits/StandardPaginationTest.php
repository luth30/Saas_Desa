<?php

namespace Tests\Unit\Traits;

use App\Traits\StandardPagination;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the StandardPagination trait.
 *
 * Validates Requirements 26.9 and 26.10:
 * - Default pagination is 20 items per page
 * - Maximum page size is capped at 100 items
 */
class StandardPaginationTest extends TestCase
{
    private function makeInstance(): object
    {
        return new class {
            use StandardPagination;
        };
    }

    public function test_default_per_page_is_twenty(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(20, $instance->perPage);
    }

    public function test_pagination_default_constant_is_twenty(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(20, $instance::PAGINATION_DEFAULT);
    }

    public function test_pagination_max_constant_is_one_hundred(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(100, $instance::PAGINATION_MAX);
    }

    public function test_resolve_per_page_returns_default_for_null(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(20, $instance::resolvePerPage(null));
    }

    public function test_resolve_per_page_returns_default_for_zero(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(20, $instance::resolvePerPage(0));
    }

    public function test_resolve_per_page_returns_default_for_negative(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(20, $instance::resolvePerPage(-5));
    }

    public function test_resolve_per_page_caps_at_one_hundred(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(100, $instance::resolvePerPage(150));
        $this->assertSame(100, $instance::resolvePerPage(101));
        $this->assertSame(100, $instance::resolvePerPage(999));
    }

    public function test_resolve_per_page_returns_exact_value_within_bounds(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(1, $instance::resolvePerPage(1));
        $this->assertSame(20, $instance::resolvePerPage(20));
        $this->assertSame(50, $instance::resolvePerPage(50));
        $this->assertSame(100, $instance::resolvePerPage(100));
    }

    public function test_resolve_per_page_handles_string_input(): void
    {
        $instance = $this->makeInstance();

        $this->assertSame(50, $instance::resolvePerPage('50'));
        $this->assertSame(20, $instance::resolvePerPage(''));
        $this->assertSame(100, $instance::resolvePerPage('200'));
    }

    public function test_initialize_caps_per_page_when_overridden(): void
    {
        $instance = $this->makeInstance();
        $instance->perPage = 200;

        $instance->initializeStandardPagination();

        $this->assertSame(100, $instance->perPage);
    }

    public function test_initialize_preserves_valid_per_page(): void
    {
        $instance = $this->makeInstance();
        $instance->perPage = 50;

        $instance->initializeStandardPagination();

        $this->assertSame(50, $instance->perPage);
    }
}
