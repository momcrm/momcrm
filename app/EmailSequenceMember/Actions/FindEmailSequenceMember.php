<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Actions;

use App\EmailBroadcast\EmailFeedbackEnum;
use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMemberCollection;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use App\EmailSequenceMember\Properties\Email;
use App\EmailSequenceMember\Properties\Id;
use App\EmailSequenceMember\Properties\NextSendAt;
use App\EmailSequenceMember\Properties\SequenceId;
use App\EmailSequenceMember\Properties\Status;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceSend\Properties\Feedback;
use App\EmailSequenceSend\Properties\MemberId;
use App\EmailSequenceSend\Properties\SequenceId as SendSequenceId;
use App\Shared\Types;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds the people going through sequences. Whoever asks has found the
 * sequence first, which is what says whose they are.
 */
final class FindEmailSequenceMember
{
    private const int PER_PAGE = 50;

    public static function byIdForSequence(?string $id, string $sequenceId): EmailSequenceMember
    {
        if ($id === null) {
            return EmailSequenceMember::new();
        }

        return EmailSequenceMember::fromEloquentModel(self::ofSequence($sequenceId)->whereKey($id)->first());
    }

    /**
     * The address of whoever a sequence's email went to; null when they
     * are no longer there.
     */
    public static function emailById(?string $id): ?string
    {
        if ($id === null) {
            return null;
        }

        return Types::nullableString(EmailSequenceMemberEloquentModel::query()->whereKey($id)->value(Email::getDatabaseTableColumnName()));
    }

    /**
     * The people of a sequence whose next email is due, the longest
     * waiting first.
     */
    public static function due(string $sequenceId, int $limit): EmailSequenceMemberCollection
    {
        return EmailSequenceMember::collect(
            self::ofSequence($sequenceId)
                ->where(Status::getDatabaseTableColumnName(), EmailSequenceMemberStatusEnum::Active->value)
                ->where(NextSendAt::getDatabaseTableColumnName(), '<=', now())
                ->orderBy(NextSendAt::getDatabaseTableColumnName())
                ->orderBy(Id::getDatabaseTableColumnName())
                ->limit($limit)
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    /**
     * A page of a sequence's people by address, narrowed when asked to: to
     * a status, or to those with an email that bounced or was reported as
     * spam.
     *
     * @return LengthAwarePaginator<int, EmailSequenceMember>
     */
    public static function paginateForSequence(string $sequenceId, EmailSequenceMemberStatusEnum|EmailFeedbackEnum|null $status = null): LengthAwarePaginator
    {
        return self::ofSequence($sequenceId)
            ->when($status, fn (Builder $query, EmailSequenceMemberStatusEnum|EmailFeedbackEnum $status) => $status instanceof EmailFeedbackEnum
                ? $query->whereIn(Id::getDatabaseTableColumnName(), EmailSequenceSendEloquentModel::query()
                    ->select(MemberId::getDatabaseTableColumnName())
                    ->where(SendSequenceId::getDatabaseTableColumnName(), $sequenceId)
                    ->where(Feedback::getDatabaseTableColumnName(), $status->value))
                : $query->where(Status::getDatabaseTableColumnName(), $status->value))
            ->orderBy(Email::getDatabaseTableColumnName())
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (EmailSequenceMemberEloquentModel $member): EmailSequenceMember => EmailSequenceMember::fromEloquentModel($member));
    }

    /**
     * How many people each of these sequences has had, and how many of
     * them are going through it, have finished or were stopped. A sequence
     * nobody has joined is left out.
     *
     * @param  list<string>  $sequenceIds
     * @return array<string, array{total: int, active: int, finished: int, stopped: int}>
     */
    public static function countsForSequences(array $sequenceIds): array
    {
        if ($sequenceIds === []) {
            return [];
        }

        $counts = [];
        $rows = EmailSequenceMemberEloquentModel::query()
            ->toBase()
            ->whereIn(SequenceId::getDatabaseTableColumnName(), $sequenceIds)
            ->groupBy(SequenceId::getDatabaseTableColumnName())
            ->select(SequenceId::getDatabaseTableColumnName())
            // The statuses are written out: raw SQL is only ever a fixed string.
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active")
            ->selectRaw("SUM(CASE WHEN status = 'finished' THEN 1 ELSE 0 END) AS finished")
            ->selectRaw("SUM(CASE WHEN status = 'stopped' THEN 1 ELSE 0 END) AS stopped")
            ->get();

        foreach ($rows as $row) {
            $row = (array) $row;
            $counts[Types::string($row[SequenceId::getDatabaseTableColumnName()])] = [
                'total' => Types::intOrZero($row['total']),
                'active' => Types::intOrZero($row['active']),
                'finished' => Types::intOrZero($row['finished']),
                'stopped' => Types::intOrZero($row['stopped']),
            ];
        }

        return $counts;
    }

    /**
     * @return Builder<EmailSequenceMemberEloquentModel>
     */
    private static function ofSequence(string $sequenceId): Builder
    {
        return EmailSequenceMemberEloquentModel::query()->where(SequenceId::getDatabaseTableColumnName(), $sequenceId);
    }
}
