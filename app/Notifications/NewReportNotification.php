<?php

namespace App\Notifications;

use App\Models\Report;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Notifies Admin_Desa users when a new citizen report is submitted.
 *
 * Delivers via the 'database' channel so notifications appear in the
 * admin dashboard notification bell.
 *
 * @see \App\Services\ReportService::create()
 */
class NewReportNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Report $report,
        public User $reporter,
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
            'type' => 'new_report',
            'report_id' => $this->report->id,
            'title' => $this->report->title,
            'category' => $this->report->category,
            'reporter_name' => $this->reporter->name,
            'message' => sprintf(
                'Laporan baru: "%s" (kategori: %s) oleh %s',
                $this->report->title,
                $this->report->category,
                $this->reporter->name,
            ),
        ];
    }
}
