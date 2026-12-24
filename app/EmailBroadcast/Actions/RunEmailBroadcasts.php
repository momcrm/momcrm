<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\Jobs\SendEmailBroadcastBatchJob;

/**
 * What the scheduler does about broadcasts each minute: begins the
 * scheduled ones whose time has come, and queues the next batch of each
 * one that is going out. Sending a batch a minute is what keeps a
 * broadcast within the rate set in config/marketing.php, and what picks a
 * broadcast up again after a worker was stopped part-way.
 */
final class RunEmailBroadcasts
{
    /**
     * @return int how many broadcasts were begun or moved along
     */
    public static function run(): int
    {
        if (! config()->boolean('marketing.broadcasts.enabled')) {
            return 0;
        }

        $sending = FindEmailBroadcast::sendingIds();

        foreach ($sending as $id) {
            SendEmailBroadcastBatchJob::dispatch($id);
        }

        $due = FindEmailBroadcast::dueIds();

        foreach ($due as $id) {
            StartEmailBroadcast::fromEmailBroadcast(FindEmailBroadcast::byId($id));
        }

        return count($sending) + count($due);
    }
}
