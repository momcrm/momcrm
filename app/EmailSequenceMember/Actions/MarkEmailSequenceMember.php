<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Actions;

use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceMember\Properties\FinishedAt;
use App\EmailSequenceMember\Properties\NextSendAt;
use App\EmailSequenceMember\Properties\SeenAt;
use App\EmailSequenceMember\Properties\SequenceId;
use App\EmailSequenceMember\Properties\Status;
use App\EmailSequenceMember\Properties\StopReason;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps how someone's time in a sequence ends. Each is one update in the
 * database that only touches someone still going through it, so nobody who
 * finished or was stopped is finished or stopped again.
 */
final class MarkEmailSequenceMember
{
    /**
     * They are past the sequence's last step. It happens when their next
     * step turns out not to be there.
     */
    public static function finished(EmailSequenceMember $member): void
    {
        self::going()->whereKey($member->getId()->toString())->update([
            Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Finished->value,
            NextSendAt::getDatabaseTableColumnName() => null,
            FinishedAt::getDatabaseTableColumnName() => now(),
        ]);
    }

    /**
     * They get no more of the sequence's emails. When their next one was
     * due is kept, for those who may carry on later.
     */
    public static function stopped(EmailSequenceMember $member, EmailSequenceStopReasonEnum $reason): bool
    {
        return self::going()->whereKey($member->getId()->toString())->update([
            Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Stopped->value,
            StopReason::getDatabaseTableColumnName() => $reason->value,
            FinishedAt::getDatabaseTableColumnName() => now(),
        ]) === 1;
    }

    /**
     * Stops everyone going through a sequence who was not found in its
     * segment at the look that began at the time given: they left it, or
     * can no longer be sent marketing emails.
     *
     * @return int how many were stopped
     */
    public static function missingAsLeft(string $sequenceId, CarbonImmutable $lookedAt): int
    {
        return self::going()
            ->where(SequenceId::getDatabaseTableColumnName(), $sequenceId)
            ->where(fn (Builder $query) => $query
                ->whereNull(SeenAt::getDatabaseTableColumnName())
                ->orWhere(SeenAt::getDatabaseTableColumnName(), '<', $lookedAt))
            ->update([
                Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Stopped->value,
                StopReason::getDatabaseTableColumnName() => EmailSequenceStopReasonEnum::Left->value,
                FinishedAt::getDatabaseTableColumnName() => now(),
            ]);
    }

    /**
     * @return Builder<EmailSequenceMemberEloquentModel>
     */
    private static function going(): Builder
    {
        return EmailSequenceMemberEloquentModel::query()->where(Status::getDatabaseTableColumnName(), EmailSequenceMemberStatusEnum::Active->value);
    }
}
