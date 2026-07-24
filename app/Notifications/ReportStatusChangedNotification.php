<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifies the reporter when their report's status changes.
 *
 * Delivers via the 'database' channel so the warga can see the update
 * in their notification feed.
 *
 * @see \App\Services\ReportService::updateStatus()
 */
class ReportStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Report $report,
        public string $newStatus,
    ) {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification for the database channel.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'report_status_changed',
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'new_status' => $this->newStatus,
            'message' => sprintf(
                'Status laporan "%s" telah berubah menjadi: %s',
                $this->report->title,
                $this->statusLabel($this->newStatus),
            ),
        ];
    }

    /**
     * Human-readable status label for the notification message.
     */
    private function statusLabel(string $status): string
    {
        return match ($status) {
            'pending' => 'Menunggu',
            'in_progress' => 'Sedang Diproses',
            'resolved' => 'Selesai',
            'rejected' => 'Ditolak',
            default => $status,
        };
    }
}
