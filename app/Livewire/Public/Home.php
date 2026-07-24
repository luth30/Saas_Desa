<?php

namespace App\Livewire\Public;

use App\Models\Gallery;
use App\Models\News;
use App\Models\Umkm;
use App\Models\VillageStatistic;
use App\Services\BudgetService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class Home extends Component
{
    public ?string $heroTitle = null;
    public ?string $heroVideo = null;
    public string $tenantName = '';
    public array $stats = [];
    public array $recentNews = [];
    public array $budgetSummary = [];
    public array $umkmHighlights = [];
    public array $tourismSpots = [];
    public ?float $latitude = null;
    public ?float $longitude = null;

    public function mount(): void
    {
        $tenant = currentTenant();

        if (! $tenant) {
            return;
        }

        $this->tenantName = $tenant->name ?? 'Desa Kami';
        $this->loadHero($tenant);
        $this->loadStats($tenant);
        $this->loadRecentNews($tenant);
        $this->loadBudgetSummary($tenant);
        $this->loadUmkmHighlights($tenant);
        $this->loadTourismSpots($tenant);
        $this->latitude = $tenant->latitude ? (float) $tenant->latitude : null;
        $this->longitude = $tenant->longitude ? (float) $tenant->longitude : null;
    }

    private function loadHero($tenant): void
    {
        $this->heroTitle = $tenant->hero_title;
        $this->heroVideo = $tenant->hero_video;
    }

    private function loadStats($tenant): void
    {
        $statistic = VillageStatistic::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('year')
            ->first();

        $this->stats = [
            [
                'label' => 'Penduduk',
                'value' => $statistic?->total_population ?? 0,
                'icon' => 'groups',
            ],
            [
                'label' => 'Kepala Keluarga',
                'value' => $statistic?->total_families ?? 0,
                'icon' => 'family_restroom',
            ],
            [
                'label' => 'RT',
                'value' => $statistic?->total_rt ?? 0,
                'icon' => 'location_city',
            ],
            [
                'label' => 'RW',
                'value' => $statistic?->total_rw ?? 0,
                'icon' => 'domain',
            ],
            [
                'label' => 'UMKM',
                'value' => $statistic?->total_umkm ?? 0,
                'icon' => 'storefront',
            ],
        ];
    }

    private function loadRecentNews($tenant): void
    {
        $news = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->limit(6)
            ->get();

        $this->recentNews = $news->map(function ($article) {
            return [
                'title' => $article->title,
                'slug' => $article->slug,
                'excerpt' => $article->excerpt,
                'featured_image' => $article->featured_image,
                'category' => $article->category,
                'published_at' => $article->published_at->translatedFormat('d M Y'),
            ];
        })->toArray();
    }

    private function loadBudgetSummary($tenant): void
    {
        try {
            $budgetService = app(BudgetService::class);
            $currentBudget = $budgetService->getCurrentBudget($tenant);

            if (! $currentBudget) {
                $this->budgetSummary = [];

                return;
            }

            $summary = $budgetService->getSummary($tenant, $currentBudget->year);

            $this->budgetSummary = [
                'total_budget' => (int) $summary['total_income'],
                'total_spent' => (int) $summary['total_expense'],
                'completion' => $summary['completion_rate'],
            ];
        } catch (\Throwable) {
            $this->budgetSummary = [];
        }
    }

    private function loadUmkmHighlights($tenant): void
    {
        try {
            $umkmEntries = Umkm::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->limit(6)
                ->get();

            $this->umkmHighlights = $umkmEntries->map(function ($umkm) {
                return [
                    'name' => $umkm->name,
                    'category' => $umkm->category,
                    'logo' => $umkm->logo,
                    'product_count' => $umkm->products()->count(),
                ];
            })->toArray();
        } catch (\Throwable) {
            $this->umkmHighlights = [];
        }
    }

    private function loadTourismSpots($tenant): void
    {
        try {
            $galleries = Gallery::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->where('is_published', true)
                ->where('category', 'wisata')
                ->orderBy('sort_order')
                ->limit(6)
                ->get();

            $this->tourismSpots = $galleries->map(function ($gallery) {
                return [
                    'title' => $gallery->title,
                    'image' => $gallery->image,
                    'description' => $gallery->description,
                ];
            })->toArray();
        } catch (\Throwable) {
            $this->tourismSpots = [];
        }
    }

    public function render(): View
    {
        return view('livewire.public.home');
    }
}
