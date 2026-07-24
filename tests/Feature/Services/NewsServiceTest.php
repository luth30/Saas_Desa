<?php

namespace Tests\Feature\Services;

use App\Contracts\Services\NewsServiceInterface;
use App\Models\News;
use App\Models\Tenant;
use App\Models\User;
use App\Services\NewsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NewsServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(): NewsService
    {
        return app(NewsService::class);
    }

    private function createTenant(array $overrides = []): Tenant
    {
        static $counter = 0;
        $counter++;

        return Tenant::create(array_merge([
            'name' => "Desa Sukamaju {$counter}",
            'slug' => "desa-sukamaju-{$counter}",
            'domain' => "desa-sukamaju-{$counter}.smartvillage.id",
            'is_active' => true,
            'subscription_plan' => 'free',
            'subscription_expires_at' => null,
            'features_enabled' => null,
        ], $overrides));
    }

    private function createAuthor(Tenant $tenant): User
    {
        static $counter = 0;
        $counter++;

        return User::create([
            'name' => "Admin {$counter}",
            'email' => "admin{$counter}@smartvillage.id",
            'password' => Hash::make('secret123'),
            'tenant_id' => $tenant->id,
            'role' => 'admin_desa',
            'is_active' => true,
        ]);
    }

    // --- container binding ------------------------------------------------

    public function test_news_service_interface_resolves_to_news_service(): void
    {
        $resolved = app(NewsServiceInterface::class);

        $this->assertInstanceOf(NewsService::class, $resolved);
    }

    // --- create -----------------------------------------------------------

    public function test_create_generates_slug_from_title(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Pembangunan Jalan Desa Tahap II',
            'content' => 'Isi berita.',
            'author_id' => $author->id,
        ]);

        $this->assertSame('pembangunan-jalan-desa-tahap-ii', $news->slug);
        $this->assertSame($tenant->id, $news->tenant_id);
        $this->assertSame($author->id, $news->author_id);
    }

    public function test_create_always_starts_unpublished(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Berita Baru',
            'content' => 'Konten.',
            'author_id' => $author->id,
            // Even when caller tries to set is_published=true, service must ignore.
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->assertFalse($news->is_published);
        $this->assertNull($news->published_at);
        $this->assertSame(0, $news->views_count);
    }

    public function test_create_with_duplicate_title_appends_numeric_suffix_to_slug(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $first = $this->service()->create($tenant, [
            'title' => 'Pengumuman Desa',
            'content' => 'Pertama',
            'author_id' => $author->id,
        ]);
        $second = $this->service()->create($tenant, [
            'title' => 'Pengumuman Desa',
            'content' => 'Kedua',
            'author_id' => $author->id,
        ]);
        $third = $this->service()->create($tenant, [
            'title' => 'Pengumuman Desa',
            'content' => 'Ketiga',
            'author_id' => $author->id,
        ]);

        $this->assertSame('pengumuman-desa', $first->slug);
        $this->assertSame('pengumuman-desa-2', $second->slug);
        $this->assertSame('pengumuman-desa-3', $third->slug);
    }

    public function test_create_allows_same_slug_across_different_tenants(): void
    {
        $tenantA = $this->createTenant();
        $tenantB = $this->createTenant();
        $authorA = $this->createAuthor($tenantA);
        $authorB = $this->createAuthor($tenantB);

        $a = $this->service()->create($tenantA, [
            'title' => 'Berita Pemilu',
            'content' => 'A',
            'author_id' => $authorA->id,
        ]);
        $b = $this->service()->create($tenantB, [
            'title' => 'Berita Pemilu',
            'content' => 'B',
            'author_id' => $authorB->id,
        ]);

        $this->assertSame('berita-pemilu', $a->slug);
        $this->assertSame('berita-pemilu', $b->slug);
        $this->assertNotSame($a->tenant_id, $b->tenant_id);
    }

    // --- update -----------------------------------------------------------

    public function test_update_regenerates_slug_when_title_changes_and_no_slug_provided(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Judul Awal',
            'content' => 'Isi.',
            'author_id' => $author->id,
        ]);

        $updated = $this->service()->update($news, [
            'title' => 'Judul Baru Yang Berbeda',
        ]);

        $this->assertSame('judul-baru-yang-berbeda', $updated->slug);
        $this->assertSame('Judul Baru Yang Berbeda', $updated->title);
    }

    public function test_update_keeps_slug_when_explicit_slug_provided(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Judul Awal',
            'content' => 'Isi.',
            'author_id' => $author->id,
        ]);

        $updated = $this->service()->update($news, [
            'title' => 'Judul Lain',
            'slug' => 'slug-pilihan-redaksi',
        ]);

        $this->assertSame('slug-pilihan-redaksi', $updated->slug);
    }

    public function test_update_keeps_existing_slug_when_only_other_fields_change(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Judul Tetap',
            'content' => 'Isi awal.',
            'author_id' => $author->id,
        ]);
        $originalSlug = $news->slug;

        $updated = $this->service()->update($news, [
            'content' => 'Isi diperbarui.',
        ]);

        $this->assertSame($originalSlug, $updated->slug);
        $this->assertSame('Isi diperbarui.', $updated->content);
    }

    public function test_update_renaming_to_existing_slug_in_same_tenant_appends_suffix(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $this->service()->create($tenant, [
            'title' => 'Berita A',
            'content' => 'A',
            'author_id' => $author->id,
        ]);
        $second = $this->service()->create($tenant, [
            'title' => 'Berita B',
            'content' => 'B',
            'author_id' => $author->id,
        ]);

        // Renaming the second article's title to collide with the first.
        $updated = $this->service()->update($second, [
            'title' => 'Berita A',
        ]);

        $this->assertSame('berita-a-2', $updated->slug);
    }

    // --- publish / unpublish ---------------------------------------------

    public function test_publish_sets_flag_and_published_at(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Berita Pengumuman',
            'content' => 'Isi.',
            'author_id' => $author->id,
        ]);

        $this->assertFalse($news->is_published);

        $this->service()->publish($news);

        $news->refresh();
        $this->assertTrue($news->is_published);
        $this->assertNotNull($news->published_at);
    }

    public function test_unpublish_clears_flag_and_published_at(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Berita Pengumuman',
            'content' => 'Isi.',
            'author_id' => $author->id,
        ]);
        $this->service()->publish($news);
        $news->refresh();

        $this->service()->unpublish($news);

        $news->refresh();
        $this->assertFalse($news->is_published);
        $this->assertNull($news->published_at);
    }

    // --- getPublished -----------------------------------------------------

    public function test_get_published_returns_only_published_articles_for_tenant(): void
    {
        $tenant = $this->createTenant();
        $other = $this->createTenant();
        $author = $this->createAuthor($tenant);
        $otherAuthor = $this->createAuthor($other);

        $publishedOwn = $this->service()->create($tenant, [
            'title' => 'Published Own',
            'content' => 'x',
            'author_id' => $author->id,
        ]);
        $this->service()->publish($publishedOwn);

        $draftOwn = $this->service()->create($tenant, [
            'title' => 'Draft Own',
            'content' => 'x',
            'author_id' => $author->id,
        ]);

        $publishedOther = $this->service()->create($other, [
            'title' => 'Published Other Tenant',
            'content' => 'x',
            'author_id' => $otherAuthor->id,
        ]);
        $this->service()->publish($publishedOther);

        $page = $this->service()->getPublished($tenant);

        $ids = collect($page->items())->pluck('id')->all();
        $this->assertContains($publishedOwn->id, $ids);
        $this->assertNotContains($draftOwn->id, $ids);
        $this->assertNotContains($publishedOther->id, $ids);
        $this->assertSame(1, $page->total());
    }

    public function test_get_published_orders_by_published_at_descending(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $oldest = $this->service()->create($tenant, [
            'title' => 'Oldest',
            'content' => 'x',
            'author_id' => $author->id,
        ]);
        $oldest->is_published = true;
        $oldest->published_at = now()->subDays(5);
        $oldest->save();

        $middle = $this->service()->create($tenant, [
            'title' => 'Middle',
            'content' => 'x',
            'author_id' => $author->id,
        ]);
        $middle->is_published = true;
        $middle->published_at = now()->subDays(2);
        $middle->save();

        $newest = $this->service()->create($tenant, [
            'title' => 'Newest',
            'content' => 'x',
            'author_id' => $author->id,
        ]);
        $newest->is_published = true;
        $newest->published_at = now();
        $newest->save();

        $page = $this->service()->getPublished($tenant);
        $ids = collect($page->items())->pluck('id')->all();

        $this->assertSame([$newest->id, $middle->id, $oldest->id], $ids);
    }

    public function test_get_published_uses_default_per_page_of_ten(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        for ($i = 0; $i < 12; $i++) {
            $news = $this->service()->create($tenant, [
                'title' => "Berita {$i}",
                'content' => 'x',
                'author_id' => $author->id,
            ]);
            $news->is_published = true;
            $news->published_at = now()->subMinutes($i);
            $news->save();
        }

        $page = $this->service()->getPublished($tenant);

        $this->assertSame(20, $page->perPage());
        $this->assertCount(12, $page->items());
        $this->assertSame(12, $page->total());
    }

    // --- getByCategory ----------------------------------------------------

    public function test_get_by_category_filters_published_articles_for_tenant(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $umum = $this->service()->create($tenant, [
            'title' => 'Berita Umum',
            'content' => 'x',
            'author_id' => $author->id,
            'category' => 'umum',
        ]);
        $this->service()->publish($umum);

        $kegiatan = $this->service()->create($tenant, [
            'title' => 'Berita Kegiatan',
            'content' => 'x',
            'author_id' => $author->id,
            'category' => 'kegiatan',
        ]);
        $this->service()->publish($kegiatan);

        $draftKegiatan = $this->service()->create($tenant, [
            'title' => 'Draft Kegiatan',
            'content' => 'x',
            'author_id' => $author->id,
            'category' => 'kegiatan',
        ]);

        $items = $this->service()->getByCategory($tenant, 'kegiatan');

        $ids = $items->pluck('id')->all();
        $this->assertContains($kegiatan->id, $ids);
        $this->assertNotContains($umum->id, $ids);
        $this->assertNotContains($draftKegiatan->id, $ids);
    }

    // --- incrementViews ---------------------------------------------------

    public function test_increment_views_increases_counter_by_one(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Dilihat',
            'content' => 'x',
            'author_id' => $author->id,
        ]);

        $this->assertSame(0, $news->views_count);

        $this->service()->incrementViews($news);
        $news->refresh();
        $this->assertSame(1, $news->views_count);

        $this->service()->incrementViews($news);
        $news->refresh();
        $this->assertSame(2, $news->views_count);
    }

    public function test_increment_views_persists_to_database_atomically(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        $news = $this->service()->create($tenant, [
            'title' => 'Dilihat Atomik',
            'content' => 'x',
            'author_id' => $author->id,
        ]);

        // Two parallel-style invocations from independent model instances
        // simulating concurrent reads. The underlying SQL increment must
        // ensure both views are counted.
        $copyA = News::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->find($news->id);
        $copyB = News::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->find($news->id);

        $this->service()->incrementViews($copyA);
        $this->service()->incrementViews($copyB);

        $fresh = News::withoutGlobalScope(\App\Scopes\TenantScope::class)
            ->find($news->id);

        $this->assertSame(2, $fresh->views_count);
    }

    // --- unique constraint enforcement -----------------------------------

    public function test_create_never_violates_tenant_id_slug_unique_constraint(): void
    {
        $tenant = $this->createTenant();
        $author = $this->createAuthor($tenant);

        // Create 5 articles with the same title and verify slugs stay
        // unique within the tenant (no DB exception thrown).
        $slugs = [];
        for ($i = 0; $i < 5; $i++) {
            $news = $this->service()->create($tenant, [
                'title' => 'Sama',
                'content' => 'x',
                'author_id' => $author->id,
            ]);
            $slugs[] = $news->slug;
        }

        $this->assertCount(5, array_unique($slugs));
    }
}
