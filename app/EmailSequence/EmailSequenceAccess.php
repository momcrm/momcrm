<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailSequence\Actions\FindEmailSequence;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequenceMember\Actions\FindEmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStep;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/**
 * Who may do what with sequences. Everyone in a team may look at them.
 * Writing them, turning them on and taking people out is for those who may
 * send the team's marketing emails: owners and admins, as with broadcasts.
 */
final class EmailSequenceAccess
{
    /**
     * The sequence the request's address names, when it is one of the
     * signed-in member's team.
     *
     * @throws CouldNotFindEmailSequence
     */
    public static function sequence(Request $request): EmailSequence
    {
        $sequence = FindEmailSequence::byIdForTeam((string) $request->route('sequence'), $request->user()?->current_team_id);

        if ($sequence->isNull()) {
            throw CouldNotFindEmailSequence::notFound();
        }

        return $sequence;
    }

    /**
     * The step the request's address names, when it is one of the sequence's.
     *
     * @throws CouldNotFindEmailSequence
     */
    public static function step(Request $request, EmailSequence $sequence): EmailSequenceStep
    {
        $step = FindEmailSequenceStep::byIdForSequence((string) $request->route('step'), $sequence->getId()->toString());

        if ($step->isNull()) {
            throw CouldNotFindEmailSequence::notFound();
        }

        return $step;
    }

    /**
     * The person the request's address names, when they are in the sequence.
     *
     * @throws CouldNotFindEmailSequence
     */
    public static function member(Request $request, EmailSequence $sequence): EmailSequenceMember
    {
        $member = FindEmailSequenceMember::byIdForSequence((string) $request->route('member'), $sequence->getId()->toString());

        if ($member->isNull()) {
            throw CouldNotFindEmailSequence::notFound();
        }

        return $member;
    }

    public static function canManage(Request $request): bool
    {
        return EmailBroadcastAccess::canManage($request);
    }

    /**
     * @throws AuthorizationException
     */
    public static function authorizeManaging(Request $request): void
    {
        EmailBroadcastAccess::authorizeManaging($request);
    }
}
