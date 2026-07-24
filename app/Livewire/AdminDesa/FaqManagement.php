<?php

namespace App\Livewire\AdminDesa;

use App\Models\Faq;
use App\Traits\StandardPagination;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin-desa', [
    'title' => 'Chatbot',
    'breadcrumb' => 'Manajemen FAQ / Chatbot',
    'subtitle' => 'Kelola pertanyaan dan jawaban chatbot',
    'breadcrumbIcon' => 'smart_toy',
])]
class FaqManagement extends Component
{
    use WithPagination, StandardPagination;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $question = '';
    public string $answer = '';
    public string $category = 'umum';
    public string $keywords = '';
    public bool $is_active = true;

    protected function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', 'in:umum,layanan,administrasi,kesehatan,pendidikan'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $tenant = currentTenant();
        $faq = Faq::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->findOrFail($id);

        $this->editingId = $faq->id;
        $this->question = $faq->question;
        $this->answer = $faq->answer;
        $this->category = $faq->category;
        $this->keywords = is_array($faq->keywords) ? implode(', ', $faq->keywords) : '';
        $this->is_active = $faq->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $keywordsArray = $this->keywords
            ? array_map('trim', explode(',', $this->keywords))
            : null;

        $data = [
            'question' => $this->question,
            'answer' => $this->answer,
            'category' => $this->category,
            'keywords' => $keywordsArray,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $faq = Faq::withoutTenantScope()
                ->where('tenant_id', $tenant->id)
                ->findOrFail($this->editingId);
            $faq->update($data);
        } else {
            $data['tenant_id'] = $tenant->id;
            Faq::withoutTenantScope()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        session()->flash('success', 'FAQ berhasil disimpan.');
    }

    public function delete(int $id): void
    {
        $tenant = currentTenant();
        Faq::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->where('id', $id)
            ->delete();
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->editingId = null;
        $this->question = '';
        $this->answer = '';
        $this->category = 'umum';
        $this->keywords = '';
        $this->is_active = true;
    }

    public function render(): View
    {
        $tenant = currentTenant();

        $faqs = Faq::withoutTenantScope()
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('hit_count')
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        return view('livewire.admin-desa.faq-management', [
            'faqs' => $faqs,
        ]);
    }
}
