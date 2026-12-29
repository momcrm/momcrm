<?php

declare(strict_types=1);

namespace App\EmailBroadcastRecipient\Actions;

use App\EmailBroadcastRecipient\EmailBroadcastRecipient;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientCollection;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientFeedbackEnum;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use App\EmailBroadcastRecipient\Properties\BroadcastId;
use App\EmailBroadcastRecipient\Properties\Email;
use App\EmailBroadcastRecipient\Properties\Feedback;
use App\EmailBroadcastRecipient\Properties\Id;
use App\EmailBroadcastRecipient\Properties\Status;
use App\EmailBroadcastRecipient\Properties\Token;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class FindEmailBroadcastRecipient
{
    public const int PER_PAGE = 50;

    /**
     * The recipient whose tracking addresses carry this token; empty if
     * there is none.
     */
    public static function byToken(string $token): EmailBroadcastRecipient
    {
        return EmailBroadcastRecipient::fromEloquentModel(
            EmailBroadcastRecipientEloquentModel::query()->where(Token::getDatabaseTableColumnName(), $token)->first(),
        );
    }

    /**
     * The next recipients of a broadcast still waiting to be sent to, in
     * the order they were picked.
     */
    public static function nextPending(string $broadcastId, int $limit): EmailBroadcastRecipientCollection
    {
        return EmailBroadcastRecipient::collect(
            self::ofBroadcast($broadcastId)
                ->where(Status::getDatabaseTableColumnName(), EmailBroadcastRecipientStatusEnum::Pending->value)
                ->orderBy(Id::getDatabaseTableColumnName())
                ->limit($limit)
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    public static function hasPending(string $broadcastId): bool
    {
        return self::ofBroadcast($broadcastId)
            ->where(Status::getDatabaseTableColumnName(), EmailBroadcastRecipientStatusEnum::Pending->value)
            ->exists();
    }

    /**
     * A page of a broadcast's recipients by address, narrowed to a status,
     * or to what came back about their email, when one is given.
     *
     * @return LengthAwarePaginator<int, EmailBroadcastRecipient>
     */
    public static function paginateForBroadcast(string $broadcastId, EmailBroadcastRecipientStatusEnum|EmailBroadcastRecipientFeedbackEnum|null $status = null): LengthAwarePaginator
    {
        return self::ofBroadcast($broadcastId)
            ->when($status, fn (Builder $query, EmailBroadcastRecipientStatusEnum|EmailBroadcastRecipientFeedbackEnum $status) => $query->where(
                $status instanceof EmailBroadcastRecipientFeedbackEnum ? Feedback::getDatabaseTableColumnName() : Status::getDatabaseTableColumnName(),
                $status->value,
            ))
            ->orderBy(Email::getDatabaseTableColumnName())
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (EmailBroadcastRecipientEloquentModel $recipient): EmailBroadcastRecipient => EmailBroadcastRecipient::fromEloquentModel($recipient));
    }

    /**
     * How each of these broadcasts has gone: how many recipients it has,
     * how many of them the email went to, did not go to or was not tried
     * for, how many opened it or followed a link in it, and how many of the
     * emails bounced or were reported as spam. A broadcast with no
     * recipients yet is left out.
     *
     * @param  list<string>  $broadcastIds
     * @return array<string, array{recipients: int, sent: int, failed: int, skipped: int, opened: int, clicked: int, bounced: int, complained: int}>
     */
    public static function statsForBroadcasts(array $broadcastIds): array
    {
        if ($broadcastIds === []) {
            return [];
        }

        $stats = [];

        $rows = EmailBroadcastRecipientEloquentModel::query()
            ->toBase()
            ->whereIn(BroadcastId::getDatabaseTableColumnName(), $broadcastIds)
            ->groupBy(BroadcastId::getDatabaseTableColumnName())
            ->select(BroadcastId::getDatabaseTableColumnName())
            // The columns and statuses are written out: raw SQL is only ever a fixed string.
            ->selectRaw('COUNT(*) AS recipients')
            ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed")
            ->selectRaw("SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) AS skipped")
            ->selectRaw('COUNT(opened_at) AS opened')
            ->selectRaw('COUNT(clicked_at) AS clicked')
            ->selectRaw("SUM(CASE WHEN feedback = 'bounced' THEN 1 ELSE 0 END) AS bounced")
            ->selectRaw("SUM(CASE WHEN feedback = 'complained' THEN 1 ELSE 0 END) AS complained")
            ->get();

        foreach ($rows as $row) {
            $row = (array) $row;

            $stats[Types::string($row[BroadcastId::getDatabaseTableColumnName()])] = [
                'recipients' => Types::intOrZero($row['recipients']),
                'sent' => Types::intOrZero($row['sent']),
                'failed' => Types::intOrZero($row['failed']),
                'skipped' => Types::intOrZero($row['skipped']),
                'opened' => Types::intOrZero($row['opened']),
                'clicked' => Types::intOrZero($row['clicked']),
                'bounced' => Types::intOrZero($row['bounced']),
                'complained' => Types::intOrZero($row['complained']),
            ];
        }

        return $stats;
    }

    /**
     * @return Builder<EmailBroadcastRecipientEloquentModel>
     */
    private static function ofBroadcast(string $broadcastId): Builder
    {
        return EmailBroadcastRecipientEloquentModel::query()->where(BroadcastId::getDatabaseTableColumnName(), $broadcastId);
    }
}
