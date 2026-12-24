<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequence\Jobs\RunEmailSequenceJob;

/**
 * Turns a sequence on, for the first time or after a pause, and queues its
 * first run. Its segment is looked at straight away: whoever is in it
 * starts the sequence, and those whose email came due during a pause get
 * it now. A sequence that is already on is left as it is.
 *
 * Whether it is fit to turn on is for whoever asks to check
 * (EmailSequenceReadiness).
 */
final class ActivateEmailSequence
{
    public static function fromEmailSequence(EmailSequence $sequence): EmailSequence
    {
        if ($sequence->getStatus()->toEnum() === EmailSequenceStatusEnum::Active) {
            return $sequence;
        }

        $sequence = UpdateEmailSequence::fromEmailSequence(
            $sequence
                ->setStatus(EmailSequenceStatusEnum::Active)
                ->setStartedAt($sequence->getStartedAt()->toNullableCarbon() ?? now())
                ->setCheckedAt(null),
        );

        RunEmailSequenceJob::dispatch($sequence->getId()->toString());

        return $sequence;
    }
}
