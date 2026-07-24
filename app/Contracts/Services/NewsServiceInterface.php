<?php

namespace App\Contracts\Services;

use App\Models\News;
use App\Models\Tenant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface NewsServiceInterface
{
    /**
     * Get a paginated list of published articles for the given tenant,
     * ordered by `published_at` descending.
     */
    public function getPublished(Tenant $tenant, int $perPage = 20): LengthAwarePaginator;

    /**
     * Create a new article for the given tenant.
     *
     * The `slug` is auto-generated from `title` when not provided. When a
     * collision exists within the same tenant, a numeric suffix is appended
     * (`-2`, `-3`, ...) until the combination of `tenant_id` and `slug`
     * becomes unique. Newly created articles always start with
     * `is_published = false` regardless of input.
     *
     * @param  array{
     *     title: string,
     *     content: string,
     *     author_id: int,
     *     slug?: string|null,
     *     excerpt?: string|null,
     *     featured_image?: string|null,
     *     category?: string|null,
     * }  $data
     */
    public function create(Tenant $tenant, array $data): News;

    /**
     * Update the given article. When the title is changed and no `slug` is
     * provided in `$data`, a new unique slug is regenerated from the new
     * title within the article's tenant.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(News $news, array $data): News;

    /**
     * Mark the article as published, setting `is_published = true` and
     * stamping `published_at` to the current time.
     */
    public function publish(News $news): void;

    /**
     * Unpublish the article, setting `is_published = false` and clearing
     * `published_at`.
     */
    public function unpublish(News $news): void;

    /**
     * Get the published articles for the given tenant filtered by category.
     *
     * @return Collection<int, News>
     */
    public function getByCategory(Tenant $tenant, string $category): Collection;

    /**
     * Atomically increment the article's view counter by 1.
     */
    public function incrementViews(News $news): void;
}
