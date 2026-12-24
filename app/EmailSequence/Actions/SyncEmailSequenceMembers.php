<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequence\Properties\CheckedAt;
use App\EmailSequenceMember\Actions\AddEmailSequenceMembers;
use App\EmailSequenceMember\Actions\MarkEmailSequenceMember;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\Segment\Segment;
use App\Segment\SegmentAudience;
use App\Segment\SegmentTargetEnum;
use App\Shared\MorphMapKeyEnum;
use Carbon\CarbonImmutable;

/**
 * Looks at a sequence's segment and brings the people going through the
 * sequence into line with it. Whoever is in the segment and can be sent
 * marketing emails starts the sequence if they are new to it, and carries
 * on if they had left. Whoever is going through it and is no longer there
 * is stopped.
 *
 * Nobody is stopped until the whole segment has been read, so a look that
 * is cut short stops no one: the next one starts over.
 */
final class SyncEmailSequenceMembers
{
    public static function forSequence(EmailSequence $sequence, Segment $segment): void
    {
        $sequenceId = $sequence->getId()->toString();
        // To the second, as the database keeps it: those seen at this look must not seem to be from before it.
        $lookedAt = CarbonImmutable::now()->startOfSecond();
        // A sequence with no steps has no wait; whoever joins it finishes at once.
        $firstDueAt = $lookedAt->addMinutes(FindEmailSequenceStep::listForSequence($sequenceId)->first()->getDelayMinutes()->toInteger());
        $recordType = $segment->getTarget()->toEnum() === SegmentTargetEnum::Contact ? MorphMapKeyEnum::Contact : MorphMapKeyEnum::Lead;

        SegmentAudience::eachEmailable(
            $segment,
            fn (array $people) => AddEmailSequenceMembers::fromPeople($sequence, $recordType, $people, $lookedAt, $firstDueAt),
        );

        MarkEmailSequenceMember::missingAsLeft($sequenceId, $lookedAt);

        EmailSequenceEloquentModel::query()
            ->withoutGlobalScopes()
            ->whereKey($sequenceId)
            ->update([CheckedAt::getDatabaseTableColumnName() => $lookedAt]);
    }
}
