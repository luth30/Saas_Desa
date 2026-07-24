<?php

namespace App\Livewire\Public;

use App\Models\Report;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.public', ['title' => 'Laporan Warga'])]
class ReportPage extends Component
{
    use WithFileUploads;

    // Form fields
    #[Validate('required|string|max:255')]
    public string $title = '';

    #[Validate('required|string|max:2000')]
    public string $description = '';

    #[Validate('required|in:infrastruktur,lingkungan,sosial,keamanan,lainnya')]
    public string $category = '';

    #[Validate(['photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048'])]
    public array $photos = [];

    #[Validate('required|string|max:100')]
    public string $reporter_name = '';

    #[Validate('nullable|string|max:20')]
    public string $reporter_phone = '';

    public ?float $latitude = null;
    public ?float $longitude = null;

    // UI state
    public bool $submitted = false;
    public ?string $trackingCode = null;

    // Status tracking
    public string $trackingSearch = '';
    public ?Report $trackedReport = null;
    public bool $trackingNotFound = false;

    /**
     * Available report categories.
     */
    public function getCategories(): array
    {
        return [
            'infrastruktur' => 'Infrastruktur',
            'lingkungan' => 'Lingkungan',
            'sosial' => 'Sosial',
            'keamanan' => 'Keamanan',
            'lainnya' => 'Lainnya',
        ];
    }

    /**
     * Get category icons for display.
     */
    public function getCategoryIcons(): array
    {
        return [
            'infrastruktur' => 'construction',
            'lingkungan' => 'park',
            'sosial' => 'groups',
            'keamanan' => 'shield',
            'lainnya' => 'more_horiz',
        ];
    }

    /**
     * Remove a photo from the upload list.
     */
    public function removePhoto(int $index): void
    {
        if (isset($this->photos[$index])) {
            unset($this->photos[$index]);
            $this->photos = array_values($this->photos);
        }
    }

    /**
     * Set location coordinates from the map picker.
     */
    public function setLocation(float $lat, float $lng): void
    {
        $this->latitude = $lat;
        $this->longitude = $lng;
    }

    /**
     * Clear the selected location.
     */
    public function clearLocation(): void
    {
        $this->latitude = null;
        $this->longitude = null;
        $this->dispatch('locationCleared');
    }

    /**
     * Submit the report (no authentication required).
     */
    public function submit(): void
    {
        $this->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'category' => 'required|in:infrastruktur,lingkungan,sosial,keamanan,lainnya',
            'photos' => 'array|max:3',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:2048',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'reporter_name' => 'required|string|max:100',
            'reporter_phone' => 'nullable|string|max:20',
        ]);

        $tenant = currentTenant();

        // Generate tracking code
        $this->trackingCode = 'RPT-' . strtoupper(Str::random(8));

        // Store report directly — supports both authenticated and guest submissions
        $report = new Report();
        $report->tenant_id = $tenant?->id;
        $report->reporter_id = Auth::id();
        $report->title = $this->title;
        $report->description = $this->description;
        $report->category = $this->category;
        $report->status = 'pending';
        $report->latitude = $this->latitude;
        $report->longitude = $this->longitude;
        $report->tracking_code = $this->trackingCode;
        $report->reporter_name = $this->reporter_name;
        $report->reporter_phone = $this->reporter_phone;
        $report->save();

        // Handle photo uploads
        if (!empty($this->photos)) {
            foreach ($this->photos as $photo) {
                $path = $photo->store("tenants/{$tenant?->id}/reports/{$report->id}", 'public');
                $report->photos()->create([
                    'path' => $path,
                    'filename' => $photo->getClientOriginalName(),
                    'size' => $photo->getSize(),
                ]);
            }
        }

        // Mark as submitted
        $this->submitted = true;

        // Reset form fields
        $this->reset(['title', 'description', 'category', 'photos', 'latitude', 'longitude', 'reporter_name', 'reporter_phone']);
    }

    /**
     * Show the form again after successful submission.
     */
    public function newReport(): void
    {
        $this->submitted = false;
        $this->trackingCode = null;
    }

    /**
     * Search for a report by tracking code.
     */
    public function searchReport(): void
    {
        $this->trackingNotFound = false;
        $this->trackedReport = null;

        if (empty($this->trackingSearch)) {
            return;
        }

        $tenant = currentTenant();

        $this->trackedReport = Report::withoutTenantScope()
            ->where('tenant_id', $tenant?->id)
            ->where('tracking_code', $this->trackingSearch)
            ->with('photos')
            ->first();

        if (!$this->trackedReport) {
            $this->trackingNotFound = true;
        }
    }

    public function render(): View
    {
        $myReports = collect();

        if (Auth::check()) {
            $myReports = Report::withoutTenantScope()
                ->where('reporter_id', Auth::id())
                ->where('tenant_id', currentTenant()?->id)
                ->with('photos')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();
        }

        return view('livewire.public.report-page', [
            'categories' => $this->getCategories(),
            'categoryIcons' => $this->getCategoryIcons(),
            'myReports' => $myReports,
        ]);
    }
}
