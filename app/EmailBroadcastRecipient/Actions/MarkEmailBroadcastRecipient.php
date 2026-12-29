<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Actions;

use App\EmailBroadcastRecipient\EmailBroadcastRecipient;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientFeedbackEnum;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use App\EmailBroadcastRecipient\Properties\BroadcastId;
use App\EmailBroadcastRecipient\Properties\ClickedAt;
use App\EmailBroadcastRecipient\Properties\Clicks;
use App\EmailBroadcastRecipient\Properties\Error;
use App\EmailBroadcastRecipient\Properties\Feedback;
use App\EmailBroadcastRecipient\Properties\OpenedAt;
use App\EmailBroadcastRecipient\Properties\Opens;
use App\EmailBroadcastRecipient\Properties\SentAt;
use App\EmailBroadcastRecipient\Properties\Status;
use App\EmailBroadcastRecipient\Properties\TeamId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Keeps what happens to a broadcast's recipients: their email going out or
 * not, what came back about it, and their opening it or following a link
 * in it. Each is one update
 * in the database, so two happening at once cannot undo one another.
 */
final class MarkEmailBroadcastRecipient
{
    /**
     * Takes a waiting recipient for sending. False when something else took
     * them first, in which case they must not be sent to.
     */
    public static function claim(EmailBroadcastRecipient $recipient): bool
    {
        return self::one($recipient)
            ->where(Status::getDatabaseTableColumnName(), EmailBroadcastRecipientStatusEnum::Pending->value)
            ->update([Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Sending->value]) === 1;
    }

    public static function sent(EmailBroadcastRecipient $recipient): void
    {
        self::one($recipient)->update([
            Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Sent->value,
            SentAt::getDatabaseTableColumnName() => now(),
            Error::getDatabaseTableColumnName() => null,
        ]);
    }

    public static function failed(EmailBroadcastRecipient $recipient, string $reason): void
    {
        self::one($recipient)->update([
            Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Failed->value,
            Error::getDatabaseTableColumnName() => Str::limit($reason, 250),
        ]);
    }

    /**
     * They were picked but not sent to on purpose, such as having
     * unsubscribed in the meantime.
     */
    public static function skipped(EmailBroadcastRecipient $recipient, string $reason): void
    {
        self::one($recipient)->update([
            Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Skipped->value,
            Error::getDatabaseTableColumnName() => Str::limit($reason, 250),
        ]);
    }

    /**
     * Recipients left as being sent to were cut short, by a worker that
     * ran out of time or was stopped. Whether their email went is not
     * known, and it is not tried again: nobody gets the same email twice.
     */
    public static function interruptedAsFailed(string $broadcastId): void
    {
        self::ofBroadcast($broadcastId)
            ->where(Status::getDatabaseTableColumnName(), EmailBroadcastRecipientStatusEnum::Sending->value)
            ->update([
                Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Failed->value,
                Error::getDatabaseTableColumnName() => __('Sending was interrupted, so it is not known whether this email went.'),
            ]);
    }

    /**
     * Everyone still waiting is skipped, as when a broadcast is cancelled.
     */
    public static function pendingAsSkipped(string $broadcastId, string $reason): void
    {
        self::ofBroadcast($broadcastId)
            ->where(Status::getDatabaseTableColumnName(), EmailBroadcastRecipientStatusEnum::Pending->value)
            ->update([
                Status::getDatabaseTableColumnName() => EmailBroadcastRecipientStatusEnum::Skipped->value,
                Error::getDatabaseTableColumnName() => Str::limit($reason, 250),
            ]);
    }

    /**
     * The first opening is the one kept; later ones are only counted.
     *
     * @return bool whether this was the first
     */
    public static function opened(EmailBroadcastRecipient $recipient): bool
    {
        $first = self::firstTime($recipient, OpenedAt::getDatabaseTableColumnName());

        self::one($recipient)->update([Opens::getDatabaseTableColumnName() => DB::raw('opens + 1')]);

        return $first;
    }

    /**
     * Following a link means the email was opened, even when the picture
     * that says so was never loaded.
     *
     * @return array{opened: bool, clicked: bool} which of the two this was the first of
     */
    public static function clicked(EmailBroadcastRecipient $recipient): array
    {
        $first = [
            'opened' => self::firstTime($recipient, OpenedAt::getDatabaseTableColumnName()),
            'clicked' => self::firstTime($recipient, ClickedAt::getDatabaseTableColumnName()),
        ];

        self::one($recipient)->update([Clicks::getDatabaseTableColumnName() => DB::raw('clicks + 1')]);

        return $first;
    }

    /**
     * Keeps that a team's email to this recipient bounced or was reported
     * as spam. A spam report is kept over a bounce, whichever comes first.
     */
    public static function feedback(string $id, string $teamId, EmailBroadcastRecipientFeedbackEnum $feedback): void
    {
        EmailBroadcastRecipientEloquentModel::query()
            ->whereKey($id)
            ->where(TeamId::getDatabaseTableColumnName(), $teamId)
            ->when($feedback === EmailBroadcastRecipientFeedbackEnum::Bounced, fn (Builder $query) => $query->whereNull(Feedback::getDatabaseTableColumnName()))
            ->update([Feedback::getDatabaseTableColumnName() => $feedback->value]);
    }

    /**
     * Sets a time that is not yet set, in one statement, so that of two
     * requests arriving together only one is the first.
     */
    private static function firstTime(EmailBroadcastRecipient $recipient, string $column): bool
    {
        return self::one($recipient)->whereNull($column)->update([$column => now()]) === 1;
    }

    /**
     * @return Builder<EmailBroadcastRecipientEloquentModel>
     */
    private static function one(EmailBroadcastRecipient $recipient): Builder
    {
        return EmailBroadcastRecipientEloquentModel::query()->whereKey($recipient->getId()->toString());
    }

    /**
     * @return Builder<EmailBroadcastRecipientEloquentModel>
     */
    private static function ofBroadcast(string $broadcastId): Builder
    {
        return EmailBroadcastRecipientEloquentModel::query()->where(BroadcastId::getDatabaseTableColumnName(), $broadcastId);
    }
}
