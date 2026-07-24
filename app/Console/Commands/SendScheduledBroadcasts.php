<?php

namespace App\Console\Commands;

use App\Contracts\Services\BroadcastServiceInterface;
use App\Models\Broadcast;
use Illuminate\Console\Command;

/**
 * Picks up broadcasts whose `scheduled_at` has arrived and dispatches their
 * delivery job. The Laravel scheduler should run this command every minute
 * (registered in routes/console.php).
 */
class SendScheduledBroadcasts extends Command
{
    /**
     * @var string
     */
    protected $signature = 'broadcasts:send-scheduled';

    /**
     * @var string
     */
    protected $description = 'Dispatch broadcasts whose scheduled_at has arrived.';

    public function handle(BroadcastServiceInterface $broadcasts): int
    {
        $due = Broadcast::query()->readyToSend()->get();

        $dispatched = 0;
        foreach ($due as $broadcast) {
            $broadcasts->sendNow($broadcast);
            $dispatched++;
        }

        $this->info("Dispatched {$dispatched} scheduled broadcast(s).");

        return self::SUCCESS;
    }
}
