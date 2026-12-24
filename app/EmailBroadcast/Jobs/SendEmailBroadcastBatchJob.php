<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Jobs;

use App\EmailBroadcast\Actions\SendEmailBroadcastBatch;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends a broadcast to its next recipients. It is queued when sending
 * begins and again each minute by the scheduler until nobody is waiting,
 * and only one runs for a broadcast at a time. It is never retried: a
 * recipient it was cut short on is not sent to again, so nobody gets the
 * same email twice.
 */
final class SendEmailBroadcastBatchJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * Shorter than the queue's retry_after, so a running batch is never
     * handed to a second worker.
     */
    public int $timeout = 75;

    /**
     * Past the timeout, so a batch that died gives way to the next.
     */
    public int $uniqueFor = 120;

    public function __construct(
        public readonly string $broadcastId,
    ) {}

    public function uniqueId(): string
    {
        return $this->broadcastId;
    }

    public function handle(): void
    {
        SendEmailBroadcastBatch::forBroadcast($this->broadcastId);
    }
}
