<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\Jobs\RunEmailSequenceJob;

/**
 * What the scheduler does for sequences each minute: queues a run of every
 * sequence that is on. A run sends what is due, so a minute between runs
 * keeps a sequence to the rate in config/marketing.php.
 */
final class RunEmailSequences
{
    /**
     * @return int how many sequences were moved along
     */
    public static function run(): int
    {
        if (! config()->boolean('marketing.broadcasts.enabled')) {
            return 0;
        }

        $active = FindEmailSequence::activeIds();

        foreach ($active as $id) {
            RunEmailSequenceJob::dispatch($id);
        }

        return count($active);
    }
}
