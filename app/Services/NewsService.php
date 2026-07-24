<?php

namespace App\Services;

use App\Contracts\Services\NewsServiceInterface;
use App\Models\News;
use App\Models\Tenant;
use App\Scopes\TenantScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NewsService implements NewsServiceInterface
{
    /**
     * Default page size for public news listings (Requirement 26.9).
     */
    public const DEFAULT_PER_PAGE = 20;

    /**
     * Maximum page size (Requirement 26.10).
     */
    public const MAX_PER_PAGE = 100;

    /**
     * {@inheritDoc}
     */
    public function getPublished(Tenant $tenant, int $perPage = self::DEFAULT_PER_PAGE): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return $this->tenantQuery($tenant)
            ->published()
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    /**
     * {@inheritDoc}
     */
    public function create(Tenant $tenant, array $data): News
    {
        $title = (string) ($data['title'] ?? '');

        $slugBase = ! empty($data['slug'])
            ? Str::slug((string) $data['slug'])
            : Str::slug($title);

        if ($slugBase === '') {
            $slugBase = 'artikel';
        }

        $slug = $this->ensureUniqueSlug($tenant, $slugBase);

        $news = new News();
        $news->tenant_id = $tenant->id;
        $news->author_id = (int) ($data['author_id'] ?? 0);
        $news->title = $title;
        $news->slug = $slug;
        $news->excerpt = $data['excerpt'] ?? null;
        $news->content = (string) ($data['content'] ?? '');
        $news->featured_image = $data['featured_image'] ?? null;
        $news->category = $data['category'] ?? 'umum';
        // Per Requirement 4.1, newly created articles always start unpublished.
        $news->is_published = false;
        $news->published_at = null;
        $news->views_count = 0;
        $news->save();

        return $news;
    }

    /**
     * {@inheritDoc}
     */
    public function update(News $news, array $data): News
    {
        $titleChanged = array_key_exists('title', $data) && $data['title'] !== $news->title;
        $slugProvided = array_key_exists('slug', $data) && ! empty($data['slug']);

        if ($titleChanged) {
            $news->title = (string) $data['title'];
        }

        if ($slugProvided) {
            $newSlug = Str::slug((string) $data['slug']);
            if ($newSlug !== $news->slug) {
                $news->slug = $this->ensureUniqueSlug(
                    $news->tenant,
                    $newSlug,
                    excludingNewsId: $news->id,
                );
            }
        } elseif ($titleChanged) {
            $base = Str::slug((string) $data['title']);
            if ($base === '') {
                $base = 'artikel';
            }
            $news->slug = $this->ensureUniqueSlug(
                $news->tenant,
                $base,
                excludingNewsId: $news->id,
            );
        }

        foreach (['excerpt', 'content', 'featured_image', 'category'] as $field) {
            if (array_key_exists($field, $data)) {
                $news->{$field} = $data[$field];
            }
        }

        $news->save();

        return $news;
    }

    /**
     * {@inheritDoc}
     */
    public function publish(News $news): void
    {
        $news->is_published = true;
        $news->published_at = now();
        $news->save();
    }

    /**
     * {@inheritDoc}
     */
    public function unpublish(News $news): void
    {
        $news->is_published = false;
        $news->published_at = null;
        $news->save();
    }

    /**
     * {@inheritDoc}
     */
    public function getByCategory(Tenant $tenant, string $category): Collection
    {
        return $this->tenantQuery($tenant)
            ->published()
            ->byCategory($category)
            ->orderByDesc('published_at')
            ->get();
    }

    /**
     * {@inheritDoc}
     *
     * Uses an arithmetic UPDATE so concurrent views do not lose increments.
     */
    public function incrementViews(News $news): void
    {
        News::withoutGlobalScope(TenantScope::class)
            ->whereKey($news->id)
            ->increment('views_count');

        $news->refresh();
    }

    /**
     * Build a base query that bypasses the global tenant scope and is
     * explicitly constrained to the given tenant. Using an explicit
     * tenant_id filter keeps the service correct regardless of whether a
     * `currentTenant` is bound to the container.
     */
    private function tenantQuery(Tenant $tenant)
    {
        return News::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id);
    }

    /**
     * Find a free slug within the tenant's namespace by appending `-2`,
     * `-3`, ... until no other article uses it. When updating an existing
     * article, that article's id may be excluded from the uniqueness check.
     */
    private function ensureUniqueSlug(Tenant $tenant, string $base, ?int $excludingNewsId = null): string
    {
        $slug = $base;
        $suffix = 2;

        while ($this->slugExists($tenant, $slug, $excludingNewsId)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Determine whether the given slug already exists for the tenant,
     * optionally ignoring a specific article id.
     */
    private function slugExists(Tenant $tenant, string $slug, ?int $excludingNewsId): bool
    {
        $query = News::withoutGlobalScope(TenantScope::class)
            ->where('tenant_id', $tenant->id)
            ->where('slug', $slug);

        if ($excludingNewsId !== null) {
            $query->where('id', '!=', $excludingNewsId);
        }

        return $query->exists();
    }
}
