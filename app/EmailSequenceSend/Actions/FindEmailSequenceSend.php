<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Actions;

use App\EmailSequenceSend\EmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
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
     * Whether the step has been sent to anyone, or was taken to be.
     */
    public static function existsForStep(string $stepId): bool
    {
        return EmailSequenceSendEloquentModel::query()->where(StepId::getDatabaseTableColumnName(), $stepId)->exists();
    }

    /**
     * How each step of a sequence has gone: how many people it went to or
     * did not, and how many opened it or followed a link in it. A step
     * nobody has been sent is left out.
     *
     * @return array<string, array{sent: int, failed: int, opened: int, clicked: int}>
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
            ->selectRaw('COUNT(opened_at) AS opened')
            ->selectRaw('COUNT(clicked_at) AS clicked')
            ->get();

        foreach ($rows as $row) {
            $row = (array) $row;
            $stats[Types::string($row[StepId::getDatabaseTableColumnName()])] = [
                'sent' => Types::intOrZero($row['sent']),
                'failed' => Types::intOrZero($row['failed']),
                'opened' => Types::intOrZero($row['opened']),
                'clicked' => Types::intOrZero($row['clicked']),
            ];
        }

        return $stats;
    }
}
