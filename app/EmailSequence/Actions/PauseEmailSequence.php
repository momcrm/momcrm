<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceStatusEnum;

/**
 * Pauses a sequence that is on. Nobody joins and nothing is sent until it
 * is turned on again; everyone stays where they are, and an email that
 * comes due meanwhile goes when it is. Only a sequence that is on can be
 * paused.
 */
final class PauseEmailSequence
{
    public static function fromEmailSequence(EmailSequence $sequence): EmailSequence
    {
        if ($sequence->getStatus()->toEnum() !== EmailSequenceStatusEnum::Active) {
            return $sequence;
        }

        return UpdateEmailSequence::fromEmailSequence($sequence->setStatus(EmailSequenceStatusEnum::Paused));
    }
}
