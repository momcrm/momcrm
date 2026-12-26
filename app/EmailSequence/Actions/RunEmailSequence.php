<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailBroadcast\MarketingSender;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\Segment\Actions\FindSegment;
use App\Team\Actions\FindTeam;

/**
 * Moves one sequence that is on along: it sends the emails that are due,
 * then, every so often, looks at its segment for people who joined or
 * left. Sending comes first, so a long look at a big segment never holds
 * anyone's email up.
 *
 * Nothing happens while the team is suspended or marketing emails are
 * turned off; everyone waits where they are. A sequence whose segment was
 * deleted has nobody to look for, so it is paused.
 */
final class RunEmailSequence
{
    /**
     * How long a look at the segment holds good, in minutes.
     */
    public const int CHECK_EVERY = 10;

    /**
     * @return int how many emails were handed to the mail server
     */
    public static function forSequence(string $sequenceId): int
    {
        $sequence = FindEmailSequence::byId($sequenceId);
        $team = FindTeam::byId($sequence->getTeamId()->toNullableString());

        if ($sequence->getStatus()->toEnum() !== EmailSequenceStatusEnum::Active || $team->isNull() || $team->isSuspended() || ! MarketingSender::hasPostalAddress($team) || ! config()->boolean('marketing.broadcasts.enabled')) {
            return 0;
        }

        $segment = FindSegment::byIdForTeam($sequence->getSegmentId()->toNullableString(), $team->getId()->toString());

        if ($segment->isNull()) {
            PauseEmailSequence::fromEmailSequence($sequence);

            return 0;
        }

        $sent = SendEmailSequenceBatch::forSequence($sequence, $team);
        $checkedAt = $sequence->getCheckedAt()->toNullableCarbon();

        if ($checkedAt === null || $checkedAt->lte(now()->subMinutes(self::CHECK_EVERY))) {
            SyncEmailSequenceMembers::forSequence($sequence, $segment);
        }

        return $sent;
    }
}
