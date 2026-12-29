<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Actions;

use App\EmailBroadcast\EmailFeedbackEnum;
use App\EmailSequenceSend\EmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendStatusEnum;
use App\EmailSequenceSend\Properties\ClickedAt;
use App\EmailSequenceSend\Properties\Clicks;
use App\EmailSequenceSend\Properties\Error;
use App\EmailSequenceSend\Properties\Feedback;
use App\EmailSequenceSend\Properties\OpenedAt;
use App\EmailSequenceSend\Properties\Opens;
use App\EmailSequenceSend\Properties\SentAt;
use App\EmailSequenceSend\Properties\SequenceId;
use App\EmailSequenceSend\Properties\Status;
use App\EmailSequenceSend\Properties\TeamId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Keeps what happens to an email of a sequence: its going out or not,
 * what came back about it, and its being opened or a link in it followed.
 */
final class MarkEmailSequenceSend
{
    public static function sent(EmailSequenceSend $send): void
    {
        self::one($send)->update([
            Status::getDatabaseTableColumnName() => EmailSequenceSendStatusEnum::Sent->value,
            SentAt::getDatabaseTableColumnName() => now(),
            Error::getDatabaseTableColumnName() => null,
        ]);
    }

    public static function failed(EmailSequenceSend $send, string $reason): void
    {
        self::one($send)->update([
            Status::getDatabaseTableColumnName() => EmailSequenceSendStatusEnum::Failed->value,
            Error::getDatabaseTableColumnName() => Str::limit($reason, 250),
        ]);
    }

    /**
     * Emails left as being sent were cut short, by a worker that ran out
     * of time or was stopped. Whether they went is not known, and they are
     * not tried again: nobody gets the same email twice.
     */
    public static function interruptedAsFailed(string $sequenceId): void
    {
        EmailSequenceSendEloquentModel::query()
            ->where(SequenceId::getDatabaseTableColumnName(), $sequenceId)
            ->where(Status::getDatabaseTableColumnName(), EmailSequenceSendStatusEnum::Sending->value)
            ->update([
                Status::getDatabaseTableColumnName() => EmailSequenceSendStatusEnum::Failed->value,
                Error::getDatabaseTableColumnName() => __('Sending was interrupted, so it is not known whether this email went.'),
            ]);
    }

    /**
     * The first opening is the one kept; later ones are only counted.
     *
     * @return bool whether this was the first
     */
    public static function opened(EmailSequenceSend $send): bool
    {
        $first = self::firstTime($send, OpenedAt::getDatabaseTableColumnName());

        self::one($send)->update([Opens::getDatabaseTableColumnName() => DB::raw('opens + 1')]);

        return $first;
    }

    /**
     * Following a link means the email was opened, even when the picture
     * that says so was never loaded.
     *
     * @return array{opened: bool, clicked: bool} which of the two this was the first of
     */
    public static function clicked(EmailSequenceSend $send): array
    {
        $first = [
            'opened' => self::firstTime($send, OpenedAt::getDatabaseTableColumnName()),
            'clicked' => self::firstTime($send, ClickedAt::getDatabaseTableColumnName()),
        ];

        self::one($send)->update([Clicks::getDatabaseTableColumnName() => DB::raw('clicks + 1')]);

        return $first;
    }

    /**
     * Keeps that a team's email bounced or was reported as spam. A spam
     * report is kept over a bounce, whichever comes first.
     */
    public static function feedback(string $id, string $teamId, EmailFeedbackEnum $feedback): void
    {
        EmailSequenceSendEloquentModel::query()
            ->whereKey($id)
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->when($feedback === EmailFeedbackEnum::Bounced, fn (Builder $query) => $query->whereNull(Feedback::getDatabaseTableColumnName()))
            ->update([Feedback::getDatabaseTableColumnName() => $feedback->value]);
    }

    /**
     * Sets a time that is not yet set, in one statement, so that of two
     * requests arriving together only one is the first.
     */
    private static function firstTime(EmailSequenceSend $send, string $column): bool
    {
        return self::one($send)->whereNull($column)->update([$column => now()]) === 1;
    }

    /**
     * @return Builder<EmailSequenceSendEloquentModel>
     */
    private static function one(EmailSequenceSend $send): Builder
    {
        return EmailSequenceSendEloquentModel::query()->whereKey($send->getId()->toString());
    }
}
