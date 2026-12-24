<?php

declare(strict_types=1);

namespace App\EmailSequence\Jobs;

use App\EmailSequence\Actions\RunEmailSequence;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Moves a sequence along: sends the emails that are due and looks at its
 * segment for people who joined or left. It is queued when the sequence is
 * turned on and each minute by the scheduler while it is on, and only one
 * runs for a sequence at a time. It is never retried: a step it was cut
 * short on is not sent again, so nobody gets the same email twice.
 */
final class RunEmailSequenceJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * Shorter than the queue's retry_after, so a running job is never
     * handed to a second worker.
     */
    public int $timeout = 75;

    /**
     * Past the timeout, so a run that died gives way to the next.
     */
    public int $uniqueFor = 120;

    public function __construct(
        public readonly string $sequenceId,
    ) {}

    public function uniqueId(): string
    {
        return $this->sequenceId;
    }

    public function handle(): void
    {
        RunEmailSequence::forSequence($this->sequenceId);
    }
}
