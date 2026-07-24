<?php

namespace App\Livewire\Public;

use App\Contracts\Services\NewsServiceInterface;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.public')]
class NewsList extends Component
{
    use WithPagination, StandardPagination;

    public function render(): View
    {
        $tenant = currentTenant();
        $news = null;

        if ($tenant) {
            $newsService = app(NewsServiceInterface::class);
            $news = $newsService->getPublished($tenant, $this->perPage);
        }

        return view('livewire.public.news-list', [
            'news' => $news,
        ]);
    }
}
