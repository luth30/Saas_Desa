<?php

namespace App\Livewire\SuperAdmin;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Jobs\SendBroadcastJob;
use App\Models\Broadcast;
use App\Models\Tenant;
use App\Services\SystemLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Super Admin → Siaran Pengumuman page (Requirements 21.1–21.7).
 *
 * Provides:
 *   - Broadcast composition form (title, target, schedule mode,
 *     content, attachment)
 *   - History table with status filter and date range filter
 *   - "Efektivitas Siaran" panel (total reach, avg read rate)
 *   - Mobile preview card
 */
#[Layout('layouts.super-admin', [
    'title' => 'Siaran Pengumuman',
    'breadcrumb' => 'Siaran Pengumuman',
    'subtitle' => 'Kirim pengumuman ke seluruh tenant atau segmen tertentu',
    'breadcrumbIcon' => 'campaign',
])]
class BroadcastComposer extends Component
{
    use WithFileUploads;

    // ─── Schedule Mode Constants ─────────────────────────────────────

    public const MODE_NOW = 'now';
    public const MODE_SCHEDULED = 'scheduled';
    public const MODE_DRAFT = 'draft';

    // ─── Composition Form ────────────────────────────────────────────

    public string $title = '';
    public string $content = '';
    public string $targetType = 'all';
    public string $scheduleMode = 'now';
    public ?string $scheduledAt = null;

    /**
     * Target filter payload. Structure depends on targetType:
     * - regional: ['provinsi' => [...]]
     * - plan:     ['plans' => [...]]
     * - specific: ['tenant_ids' => [...]]
     */
    public array $targetFilter = [];

    // Attachment
    public $attachment = null;

    // ─── History Filters ─────────────────────────────────────────────

    public string $statusFilter = '';
    public ?string $fromDate = null;
    public ?string $toDate = null;

    // ─── Available Options ───────────────────────────────────────────

    public array $availableProvinsi = [];
    public array $availablePlans = ['free', 'starter', 'enterprise'];

    public function mount(): void
    {
        $this->availableProvinsi = Tenant::query()
            ->whereNotNull('provinsi')
            ->distinct()
            ->pluck('provinsi')
            ->sort()
            ->values()
            ->all();
    }

    // ─── Actions ─────────────────────────────────────────────────────

    /**
     * Compose and dispatch/schedule/save the broadcast.
     */
    public function submit(): void
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'min:1'],
            'targetType' => ['required', 'in:all,regional,plan,specific'],
            'scheduleMode' => ['required', 'in:now,scheduled,draft'],
            'scheduledAt' => ['nullable', 'required_if:scheduleMode,scheduled', 'date', 'after:now'],
            'attachment' => ['nullable', 'file', 'max:10240'],
        ];

        // Conditional validation for target filters
        if ($this->targetType === 'plan') {
            $rules['targetFilter.plans'] = ['required', 'array', 'min:1'];
        }
        if ($this->targetType === 'specific') {
            $rules['targetFilter.tenant_ids'] = ['required', 'array', 'min:1'];
        }
        if ($this->targetType === 'regional') {
            $rules['targetFilter.provinsi'] = ['required', 'array', 'min:1'];
        }

        $this->validate($rules, [
            'title.required' => 'Judul siaran wajib diisi.',
            'content.required' => 'Konten siaran wajib diisi.',
            'scheduledAt.required_if' => 'Waktu jadwal wajib diisi untuk mode terjadwal.',
            'scheduledAt.after' => 'Waktu jadwal harus di masa depan.',
            'targetFilter.plans.required' => 'Pilih minimal satu paket langganan.',
            'targetFilter.plans.min' => 'Pilih minimal satu paket langganan.',
            'targetFilter.tenant_ids.required' => 'Pilih minimal satu desa.',
            'targetFilter.tenant_ids.min' => 'Pilih minimal satu desa.',
            'targetFilter.provinsi.required' => 'Pilih minimal satu provinsi.',
            'targetFilter.provinsi.min' => 'Pilih minimal satu provinsi.',
        ]);

        $service = app(BroadcastServiceInterface::class);

        // Build target filter based on target type
        $resolvedFilter = $this->resolveTargetFilter();

        // Handle attachment upload
        $attachments = null;
        if ($this->attachment) {
            $path = $this->attachment->store('broadcasts/attachments', 'local');
            $attachments = [[
                'path' => $path,
                'name' => $this->attachment->getClientOriginalName(),
                'size' => $this->attachment->getSize(),
            ]];
        }

        // Compose the broadcast (always starts as draft)
        $broadcast = $service->compose([
            'title' => $this->title,
            'content' => $this->content,
            'target_type' => $this->targetType,
            'target_filter' => $resolvedFilter,
            'attachments' => $attachments,
            'sender_id' => auth()->id(),
        ]);

        // Apply schedule mode
        match ($this->scheduleMode) {
            self::MODE_NOW => $service->sendNow($broadcast),
            self::MODE_SCHEDULED => $service->schedule($broadcast, Carbon::parse($this->scheduledAt)),
            default => null, // Already saved as draft
        };

        $this->logBroadcast($broadcast);
        $this->resetForm();

        $statusLabel = match ($this->scheduleMode) {
            self::MODE_NOW => 'dikirim',
            self::MODE_SCHEDULED => 'dijadwalkan',
            default => 'disimpan sebagai draft',
        };

        session()->flash('broadcast-flash', "Siaran \"{$broadcast->title}\" berhasil {$statusLabel}.");
    }

    /**
     * Resend a previously-sent broadcast. Resets counters and
     * re-dispatches the delivery job.
     */
    public function resendBroadcast(int $broadcastId): void
    {
        $broadcast = Broadcast::findOrFail($broadcastId);

        $broadcast->forceFill([
            'status' => 'queued',
            'sent_at' => null,
            'reach_count' => 0,
            'read_count' => 0,
        ])->save();

        SendBroadcastJob::dispatch($broadcast);

        SystemLogger::record(
            level: 'info',
            action: 'broadcast.resent',
            message: "Super admin mengirim ulang siaran \"{$broadcast->title}\" (#{$broadcast->id}).",
            context: [
                'broadcast_id' => $broadcast->id,
            ],
            userId: auth()->id(),
        );

        session()->flash('broadcast-flash', "Siaran \"{$broadcast->title}\" dikirim ulang.");
    }

    /**
     * Reset the composition form to defaults.
     */
    public function resetForm(): void
    {
        $this->title = '';
        $this->content = '';
        $this->targetType = 'all';
        $this->scheduleMode = 'now';
        $this->scheduledAt = null;
        $this->targetFilter = [];
        $this->attachment = null;
        $this->resetErrorBag();
    }

    /**
     * Clear history filters.
     */
    public function clearFilters(): void
    {
        $this->statusFilter = '';
        $this->fromDate = null;
        $this->toDate = null;
    }

    // ─── Render ──────────────────────────────────────────────────────

    public function render(): View
    {
        $service = app(BroadcastServiceInterface::class);

        // History with filters
        $historyFilters = [];
        if ($this->statusFilter !== '') {
            $historyFilters['status'] = $this->statusFilter;
        }
        if ($this->fromDate) {
            $historyFilters['from'] = $this->fromDate;
        }
        if ($this->toDate) {
            $historyFilters['to'] = $this->toDate;
        }
        $historyFilters['per_page'] = 10;

        $history = $service->history($historyFilters);

        // Effectiveness summary for current month
        $now = Carbon::now();
        $effectiveness = $service->effectivenessSummary(
            $now->copy()->startOfMonth(),
            $now->copy()->endOfMonth(),
        );

        // Available tenants for "specific" target
        $tenants = Tenant::query()
            ->select('id', 'name', 'provinsi', 'subscription_plan')
            ->orderBy('name')
            ->get();

        return view('livewire.super-admin.broadcast-composer', [
            'history' => $history,
            'effectiveness' => $effectiveness,
            'tenants' => $tenants,
        ]);
    }

    // ─── Private Helpers ─────────────────────────────────────────────

    private function resolveTargetFilter(): ?array
    {
        return match ($this->targetType) {
            'regional' => ['provinsi' => $this->targetFilter['provinsi'] ?? []],
            'plan' => ['plans' => $this->targetFilter['plans'] ?? []],
            'specific' => ['tenant_ids' => $this->targetFilter['tenant_ids'] ?? []],
            default => null,
        };
    }

    private function logBroadcast(Broadcast $broadcast): void
    {
        SystemLogger::record(
            level: 'info',
            action: 'broadcast.composed',
            message: "Super admin membuat siaran \"{$broadcast->title}\" (status: {$broadcast->status}, target: {$broadcast->target_type}).",
            context: [
                'broadcast_id' => $broadcast->id,
                'target_type' => $broadcast->target_type,
                'status' => $broadcast->status,
            ],
            userId: auth()->id(),
        );
    }
}
