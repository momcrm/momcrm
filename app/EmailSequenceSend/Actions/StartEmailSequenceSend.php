<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Actions;

use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use App\EmailSequenceMember\Properties\FinishedAt;
use App\EmailSequenceMember\Properties\NextSendAt;
use App\EmailSequenceMember\Properties\Position;
use App\EmailSequenceMember\Properties\Status as MemberStatus;
use App\EmailSequenceSend\EmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendStatusEnum;
use App\EmailSequenceSend\Properties\MemberId;
use App\EmailSequenceSend\Properties\SequenceId;
use App\EmailSequenceSend\Properties\Status;
use App\EmailSequenceSend\Properties\StepId;
use App\EmailSequenceSend\Properties\TeamId;
use App\EmailSequenceSend\Properties\Token;
use App\EmailSequenceStep\EmailSequenceStep;
use Illuminate\Support\Facades\DB;

/**
 * Takes someone's next step to be sent, before the email is handed to the
 * mail server. In one go it moves them on, to wait for the step after it
 * or to having finished, and writes down that this step is being sent to
 * them.
 *
 * Moving them on first is what keeps anyone from getting a step twice:
 * whatever happens to the email afterwards, they are past it. If something
 * else moved them on meanwhile, nothing is taken and nothing may be sent.
 */
final class StartEmailSequenceSend
{
    /**
     * @param  EmailSequenceStep  $step  the step at the member's position
     * @param  EmailSequenceStep  $next  the step after it; empty when there is none
     * @param  EmailSequenceSendStatusEnum  $as  Skipped when the step is not for them: they are moved on all the same, and it is kept that they passed it by
     * @return EmailSequenceSend the email to send; empty when it was not theirs to take
     */
    public static function for(EmailSequenceMember $member, EmailSequenceStep $step, EmailSequenceStep $next, EmailSequenceSendStatusEnum $as = EmailSequenceSendStatusEnum::Sending): EmailSequenceSend
    {
        $position = $member->getPosition()->toInteger();

        return DB::transaction(function () use ($member, $step, $next, $position, $as): EmailSequenceSend {
            $taken = EmailSequenceMemberEloquentModel::query()
                ->whereKey($member->getId()->toString())
                ->where(MemberStatus::getDatabaseTableColumnName(), EmailSequenceMemberStatusEnum::Active->value)
                ->where(Position::getDatabaseTableColumnName(), $position)
                ->update($next->isNull() ? [
                    Position::getDatabaseTableColumnName() => $position + 1,
                    MemberStatus::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Finished->value,
                    NextSendAt::getDatabaseTableColumnName() => null,
                    FinishedAt::getDatabaseTableColumnName() => now(),
                ] : [
                    Position::getDatabaseTableColumnName() => $position + 1,
                    NextSendAt::getDatabaseTableColumnName() => now()->addMinutes($next->getDelayMinutes()->toInteger()),
                ]);

            if ($taken !== 1) {
                return EmailSequenceSend::new();
            }

            return EmailSequenceSend::fromEloquentModel(EmailSequenceSendEloquentModel::query()->create([
                SequenceId::getDatabaseTableColumnName() => $step->getSequenceId()->toString(),
                StepId::getDatabaseTableColumnName() => $step->getId()->toString(),
                MemberId::getDatabaseTableColumnName() => $member->getId()->toString(),
                TeamId::getDatabaseTableColumnName() => $step->getTeamId()->toString(),
                Token::getDatabaseTableColumnName() => Token::generate(),
                Status::getDatabaseTableColumnName() => $as->value,
            ]));
        });
    }
}
