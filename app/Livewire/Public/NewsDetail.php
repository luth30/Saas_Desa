<?php

namespace App\Livewire\Public;

use App\Contracts\Services\NewsServiceInterface;
use App\Models\News;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[Layout('layouts.public')]
class NewsDetail extends Component
{
    public string $slug = '';
    public array $article = [];

    public function mount(string $slug): void
    {
        $this->slug = $slug;

        $tenant = currentTenant();

        if (! $tenant) {
            abort(404);
        }

        $news = News::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('slug', $slug)
            ->where('is_published', true)
            ->whereNotNull('published_at')
            ->first();

        if (! $news) {
            abort(404);
        }

        // Increment views count (Requirement 4.5)
        $newsService = app(NewsServiceInterface::class);
        $newsService->incrementViews($news);

        $this->article = [
            'title' => $news->title,
            'content' => $news->content,
            'excerpt' => $news->excerpt,
            'featured_image' => $news->featured_image,
            'category' => $news->category,
            'views_count' => $news->views_count,
            'published_at' => $news->published_at->translatedFormat('d F Y'),
            'author_name' => $news->author?->name ?? 'Admin',
        ];
    }

    public function render(): View
    {
        return view('livewire.public.news-detail');
    }
}
