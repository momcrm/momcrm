<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Actions;

use App\EmailBroadcast\EmailFeedbackEnum;
use App\EmailSequenceSend\EmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceSend\Properties\Feedback;
use App\EmailSequenceSend\Properties\Id;
use App\EmailSequenceSend\Properties\MemberId;
use App\EmailSequenceSend\Properties\SequenceId;
use App\EmailSequenceSend\Properties\StepId;
use App\EmailSequenceSend\Properties\Token;
use App\Shared\Types;

final class FindEmailSequenceSend
{
    /**
     * The email whose tracking addresses carry this token; empty if there
     * is none.
     */
    public static function byToken(string $token): EmailSequenceSend
    {
        return EmailSequenceSend::fromEloquentModel(
            EmailSequenceSendEloquentModel::query()->where(Token::getDatabaseTableColumnName(), $token)->first(),
        );
    }

    /**
     * The one time this step came to this person: sent, not sent or passed
     * by. Empty when it never has, or either is not given.
     */
    public static function forMemberAndStep(?string $memberId, ?string $stepId): EmailSequenceSend
    {
        if ($memberId === null || $stepId === null) {
            return EmailSequenceSend::new();
        }

        return EmailSequenceSend::fromEloquentModel(
            EmailSequenceSendEloquentModel::query()
                ->where(MemberId::getDatabaseTableColumnName(), $memberId)
                ->where(StepId::getDatabaseTableColumnName(), $stepId)
                ->first(),
        );
    }

    /**
     * Whether the step has come to anyone: been sent to them, taken to be,
     * or passed by.
     */
    public static function existsForStep(string $stepId): bool
    {
        return EmailSequenceSendEloquentModel::query()->where(StepId::getDatabaseTableColumnName(), $stepId)->exists();
    }

    /**
     * The email that bounced or was reported as spam, for each of these
     * people who has one: the latest, but a spam report over a bounce.
     *
     * @param  list<string>  $memberIds
     * @return array<string, EmailSequenceSend>
     */
    public static function withFeedbackForMembers(array $memberIds): array
    {
        $found = [];
        $sends = EmailSequenceSendEloquentModel::query()
            ->whereIn(MemberId::getDatabaseTableColumnName(), $memberIds)
            ->whereNotNull(Feedback::getDatabaseTableColumnName())
            ->orderBy(Id::getDatabaseTableColumnName())
            ->get();

        foreach ($sends as $model) {
            $send = EmailSequenceSend::fromEloquentModel($model);
            $memberId = $send->getMemberId()->toString();

            if ($send->getFeedback()->toFeedbackEnum() === EmailFeedbackEnum::Complained || ($found[$memberId] ?? null)?->getFeedback()->toFeedbackEnum() !== EmailFeedbackEnum::Complained) {
                $found[$memberId] = $send;
            }
        }

        return $found;
    }

    /**
     * How each step of a sequence has gone: how many people it went to, did
     * not go to or was not for, how many opened it or followed a link in
     * it, and how many of the emails bounced or were reported as spam. A
     * step that has come to nobody is left out.
     *
     * @return array<string, array{sent: int, failed: int, skipped: int, opened: int, clicked: int, bounced: int, complained: int}>
     */
    public static function statsForSequence(string $sequenceId): array
    {
        $stats = [];
        $rows = EmailSequenceSendEloquentModel::query()
            ->toBase()
            ->where(SequenceId::getDatabaseTableColumnName(), $sequenceId)
            ->groupBy(StepId::getDatabaseTableColumnName())
            ->select(StepId::getDatabaseTableColumnName())
            // The columns and statuses are written out: raw SQL is only ever a fixed string.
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
            $stats[Types::string($row[StepId::getDatabaseTableColumnName()])] = [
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
}
