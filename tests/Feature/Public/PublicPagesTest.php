<?php

namespace Tests\Feature\Public;

use App\Models\News;
use App\Models\Tenant;
use App\Models\User;
use App\Models\VillageStatistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;
    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Desa Sukamaju',
            'slug' => 'desa-sukamaju',
            'domain' => 'desa-sukamaju.smartvillage.test',
            'primary_color' => '#10b981',
            'secondary_color' => '#059669',
            'hero_title' => 'Selamat Datang di Desa Sukamaju',
            'hero_video' => null,
            'is_active' => true,
            'subscription_plan' => 'starter',
        ]);

        $this->author = User::create([
            'name' => 'Admin Desa',
            'email' => 'admin@sukamaju.test',
            'password' => bcrypt('password'),
            'role' => 'admin_desa',
            'tenant_id' => $this->tenant->id,
            'is_active' => true,
        ]);
    }

    public function test_home_page_renders_with_hero_section(): void
    {
        $response = $this->get('http://desa-sukamaju.smartvillage.test/');

        $response->assertOk();
        $response->assertSee('Selamat Datang di Desa Sukamaju');
    }

    public function test_home_page_shows_village_stats(): void
    {
        VillageStatistic::create([
            'tenant_id' => $this->tenant->id,
            'total_population' => 5000,
            'total_families' => 1200,
            'total_rt' => 20,
            'total_rw' => 5,
            'total_umkm' => 50,
            'year' => 2024,
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.test/');

        $response->assertOk();
        $response->assertSee('5,000');
        $response->assertSee('Penduduk');
    }

    public function test_home_page_shows_recent_news(): void
    {
        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Berita Terbaru Desa',
            'slug' => 'berita-terbaru-desa',
            'content' => 'Isi berita terbaru.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.test/');

        $response->assertOk();
        $response->assertSee('Berita Terbaru Desa');
    }

    public function test_news_listing_shows_published_articles(): void
    {
        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Publik',
            'slug' => 'artikel-publik',
            'content' => 'Isi artikel.',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Draft',
            'slug' => 'artikel-draft',
            'content' => 'Isi draft.',
            'is_published' => false,
            'published_at' => null,
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita');

        $response->assertOk();
        $response->assertSee('Artikel Publik');
        $response->assertDontSee('Artikel Draft');
    }

    public function test_news_listing_is_paginated_at_20_per_page(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            News::create([
                'tenant_id' => $this->tenant->id,
                'author_id' => $this->author->id,
                'title' => "Artikel Nomor {$i}",
                'slug' => "artikel-nomor-{$i}",
                'content' => "Isi artikel {$i}.",
                'is_published' => true,
                'published_at' => now()->subMinutes($i),
            ]);
        }

        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita');

        $response->assertOk();
        // First page should show 20 articles (most recent first)
        $response->assertSee('Artikel Nomor 1');
        $response->assertSee('Artikel Nomor 20');
        // Article 21+ should be on page 2
        $response->assertDontSee('Artikel Nomor 21');
    }

    public function test_news_listing_ordered_by_published_at_desc(): void
    {
        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Lama',
            'slug' => 'artikel-lama',
            'content' => 'Isi lama.',
            'is_published' => true,
            'published_at' => now()->subDays(5),
        ]);

        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Baru',
            'slug' => 'artikel-baru',
            'content' => 'Isi baru.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita');

        $response->assertOk();
        // Both should be visible, newer first
        $response->assertSeeInOrder(['Artikel Baru', 'Artikel Lama']);
    }

    public function test_news_detail_shows_published_article(): void
    {
        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Detail',
            'slug' => 'artikel-detail',
            'content' => '<p>Konten lengkap artikel.</p>',
            'is_published' => true,
            'published_at' => now(),
            'views_count' => 5,
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita/artikel-detail');

        $response->assertOk();
        $response->assertSee('Artikel Detail');
        $response->assertSee('Konten lengkap artikel.');
    }

    public function test_news_detail_increments_views_count(): void
    {
        $news = News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Views',
            'slug' => 'artikel-views',
            'content' => 'Isi artikel.',
            'is_published' => true,
            'published_at' => now(),
            'views_count' => 10,
        ]);

        $this->get('http://desa-sukamaju.smartvillage.test/berita/artikel-views');

        $news->refresh();
        $this->assertEquals(11, $news->views_count);
    }

    public function test_news_detail_returns_404_for_unpublished_article(): void
    {
        News::create([
            'tenant_id' => $this->tenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Draft',
            'slug' => 'artikel-draft',
            'content' => 'Isi draft.',
            'is_published' => false,
            'published_at' => null,
        ]);

        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita/artikel-draft');

        $response->assertNotFound();
    }

    public function test_news_detail_returns_404_for_nonexistent_slug(): void
    {
        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita/tidak-ada');

        $response->assertNotFound();
    }

    public function test_news_detail_returns_404_for_other_tenant_article(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Desa Lain',
            'slug' => 'desa-lain',
            'domain' => 'desa-lain.smartvillage.test',
            'primary_color' => '#3b82f6',
            'secondary_color' => '#2563eb',
            'is_active' => true,
            'subscription_plan' => 'free',
        ]);

        News::create([
            'tenant_id' => $otherTenant->id,
            'author_id' => $this->author->id,
            'title' => 'Artikel Desa Lain',
            'slug' => 'artikel-desa-lain',
            'content' => 'Isi artikel desa lain.',
            'is_published' => true,
            'published_at' => now(),
        ]);

        // Accessing from desa-sukamaju domain should not find the other tenant's article
        $response = $this->get('http://desa-sukamaju.smartvillage.test/berita/artikel-desa-lain');

        $response->assertNotFound();
    }
}
