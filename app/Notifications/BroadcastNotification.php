<?php

namespace App\Notifications;

use App\Models\Broadcast;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Delivers a platform broadcast announcement to target audience users.
 *
 * Delivers via the 'database' channel so users see the broadcast in
 * their notification feed / bell icon.
 *
 * @see \App\Jobs\SendBroadcastJob
 */
class BroadcastNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Broadcast $broadcast,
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
            'type' => 'broadcast',
            'broadcast_id' => $this->broadcast->id,
            'title' => $this->broadcast->title,
            'content' => $this->broadcast->content,
            'sender_id' => $this->broadcast->sender_id,
            'message' => sprintf(
                'Pengumuman: %s',
                $this->broadcast->title,
            ),
        ];
    }
}
