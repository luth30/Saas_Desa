<?php

namespace App\Jobs;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Models\Broadcast;
use App\Models\User;
use App\Notifications\BroadcastNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Delivers a broadcast announcement to its target audience.
 *
 * The job resolves the recipient tenants via {@see BroadcastServiceInterface::targetRecipients},
 * "delivers" the announcement to each tenant (the actual notification class
 * is wired in task 15.3), and stamps the broadcast as `sent` once all
 * recipients have been processed.
 */
class SendBroadcastJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * Number of times the job may be attempted before being marked failed.
     */
    public int $tries = 3;

    public function __construct(
        public Broadcast $broadcast,
    ) {
    }

    public function handle(BroadcastServiceInterface $broadcasts): void
    {
        // Re-fetch to make sure we operate on persisted state; aborting if
        // the broadcast was deleted or already delivered while queued.
        $broadcast = Broadcast::find($this->broadcast->id);
        if ($broadcast === null) {
            return;
        }

        if ($broadcast->status === 'sent') {
            return;
        }

        $recipients = $broadcasts->targetRecipients($broadcast);

        // Resolve all users belonging to the target tenants and send
        // the BroadcastNotification to each of them via the database channel.
        $tenantIds = $recipients->pluck('id')->all();
        $users = User::whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->get();

        if ($users->isNotEmpty()) {
            Notification::send($users, new BroadcastNotification($broadcast));
        }

        $reach = $users->count();

        $broadcast->forceFill([
            'status' => 'sent',
            'sent_at' => now(),
            'reach_count' => $reach,
        ])->save();
    }

    /**
     * Mark the broadcast as `failed` when the queue worker exhausts retries
     * so the Super Admin history surface can flag it for re-send.
     */
    public function failed(Throwable $exception): void
    {
        $broadcast = Broadcast::find($this->broadcast->id);
        if ($broadcast === null) {
            return;
        }

        $broadcast->forceFill(['status' => 'failed'])->save();
    }
}
