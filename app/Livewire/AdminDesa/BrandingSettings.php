<?php

namespace App\Livewire\AdminDesa;

use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin-desa', [
    'title' => 'Pengaturan',
    'breadcrumb' => 'Pengaturan Branding',
    'subtitle' => 'Kustomisasi tampilan website desa',
    'breadcrumbIcon' => 'palette',
])]
class BrandingSettings extends Component
{
    use WithFileUploads;

    public string $primary_color = '';
    public string $secondary_color = '';
    public $newLogo = null;
    public string $existingLogo = '';
    public string $hero_title = '';
    public string $hero_video = '';
    public string $navbar_config = '';

    protected function rules(): array
    {
        return [
            'primary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'newLogo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,heic', 'max:5120'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_video' => ['nullable', 'string', 'max:500'],
            'navbar_config' => ['nullable', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'primary_color.regex' => 'Warna primer harus berformat hex yang valid (contoh: #10b981).',
            'secondary_color.regex' => 'Warna sekunder harus berformat hex yang valid (contoh: #059669).',
        ];
    }

    public function mount(): void
    {
        $tenant = currentTenant();

        $this->primary_color = $tenant->primary_color ?? '#10b981';
        $this->secondary_color = $tenant->secondary_color ?? '#059669';
        $this->existingLogo = $tenant->logo ?? '';
        $this->hero_title = $tenant->hero_title ?? '';
        $this->hero_video = $tenant->hero_video ?? '';
        $this->navbar_config = $tenant->navbar_config ? json_encode($tenant->navbar_config, JSON_PRETTY_PRINT) : '';
    }

    public function save(): void
    {
        $this->validate();
        $tenant = currentTenant();

        $navbarConfig = null;
        if ($this->navbar_config) {
            $decoded = json_decode($this->navbar_config, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $navbarConfig = $decoded;
            } else {
                $this->addError('navbar_config', 'Format JSON tidak valid.');
                return;
            }
        }

        $logoPath = $this->existingLogo ?: null;
        if ($this->newLogo) {
            // Delete old logo if exists
            if ($tenant->logo) {
                $oldPath = str_replace('/storage/', '', $tenant->logo);
                Storage::disk('public')->delete($oldPath);
            }
            $logoPath = '/storage/' . $this->newLogo->store('branding/' . $tenant->id, 'public');
        }

        $tenant->update([
            'primary_color' => $this->primary_color,
            'secondary_color' => $this->secondary_color,
            'logo' => $logoPath,
            'hero_title' => $this->hero_title ?: null,
            'hero_video' => $this->hero_video ?: null,
            'navbar_config' => $navbarConfig,
        ]);

        $this->existingLogo = $logoPath ?? '';
        $this->newLogo = null;

        session()->flash('success', 'Pengaturan branding berhasil disimpan.');
    }

    public function render(): View
    {
        return view('livewire.admin-desa.branding-settings');
    }
}
