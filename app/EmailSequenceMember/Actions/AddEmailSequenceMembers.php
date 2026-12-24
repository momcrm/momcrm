<?php

declare(strict_types=1);

namespace App\EmailSequenceMember\Actions;

use App\EmailPreference\Properties\Email as PreferenceEmail;
use App\EmailSequence\EmailSequence;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceMember\Properties\Company;
use App\EmailSequenceMember\Properties\Email;
use App\EmailSequenceMember\Properties\FinishedAt;
use App\EmailSequenceMember\Properties\FirstName;
use App\EmailSequenceMember\Properties\Id;
use App\EmailSequenceMember\Properties\LastName;
use App\EmailSequenceMember\Properties\NextSendAt;
use App\EmailSequenceMember\Properties\Position;
use App\EmailSequenceMember\Properties\RecordId;
use App\EmailSequenceMember\Properties\RecordType;
use App\EmailSequenceMember\Properties\SeenAt;
use App\EmailSequenceMember\Properties\SequenceId;
use App\EmailSequenceMember\Properties\Status;
use App\EmailSequenceMember\Properties\StopReason;
use App\EmailSequenceMember\Properties\TeamId;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Table;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Takes a batch of the people found in a sequence's segment and does what
 * finding them there means. Someone new starts the sequence. Someone
 * already in it is left where they are, so an address goes through a
 * sequence once however many leads and contacts share it. Someone who was
 * stopped for having left the segment or unsubscribed carries on from
 * where they were; someone a team member took out stays out.
 *
 * Everyone found is marked as seen at this look, which is how those who
 * were not found are known afterwards.
 */
final class AddEmailSequenceMembers
{
    /**
     * @param  list<array{id: string, email: string, first_name: ?string, last_name: ?string, company: ?string}>  $people
     * @param  CarbonImmutable  $seenAt  when this look at the segment began
     * @param  CarbonImmutable  $firstDueAt  when someone new gets the first step
     */
    public static function fromPeople(EmailSequence $sequence, MorphMapKeyEnum $recordType, array $people, CarbonImmutable $seenAt, CarbonImmutable $firstDueAt): void
    {
        $sequenceId = $sequence->getId()->toString();
        $rows = [];

        foreach ($people as $person) {
            $email = PreferenceEmail::normalise($person['email']);

            if ($email === null) {
                continue;
            }

            $rows[$email] ??= [
                Id::getDatabaseTableColumnName() => Id::generate()->toString(),
                SequenceId::getDatabaseTableColumnName() => $sequenceId,
                TeamId::getDatabaseTableColumnName() => $sequence->getTeamId()->toString(),
                Email::getDatabaseTableColumnName() => $email,
                FirstName::getDatabaseTableColumnName() => $person['first_name'],
                LastName::getDatabaseTableColumnName() => $person['last_name'],
                Company::getDatabaseTableColumnName() => $person['company'],
                RecordType::getDatabaseTableColumnName() => $recordType->value,
                RecordId::getDatabaseTableColumnName() => $person['id'],
                Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Active->value,
                Position::getDatabaseTableColumnName() => 0,
                NextSendAt::getDatabaseTableColumnName() => $firstDueAt,
                SeenAt::getDatabaseTableColumnName() => $seenAt,
                'created_at' => $seenAt,
                'updated_at' => $seenAt,
            ];
        }

        if ($rows === []) {
            return;
        }

        $table = DB::table(Table::EmailSequenceMembers->value);
        $found = fn () => $table->clone()
            ->where(SequenceId::getDatabaseTableColumnName(), $sequenceId)
            ->whereIn(Email::getDatabaseTableColumnName(), array_keys($rows));

        $table->clone()->insertOrIgnore(array_values($rows));

        $found()->update([SeenAt::getDatabaseTableColumnName() => $seenAt]);

        // Their next email stays due when it was, or goes at once if that time has passed.
        $found()
            ->where(Status::getDatabaseTableColumnName(), EmailSequenceMemberStatusEnum::Stopped->value)
            ->whereIn(StopReason::getDatabaseTableColumnName(), array_map(
                fn (EmailSequenceStopReasonEnum $reason): string => $reason->value,
                array_filter(EmailSequenceStopReasonEnum::cases(), fn (EmailSequenceStopReasonEnum $reason): bool => $reason->resumes()),
            ))
            ->update([
                Status::getDatabaseTableColumnName() => EmailSequenceMemberStatusEnum::Active->value,
                StopReason::getDatabaseTableColumnName() => null,
                FinishedAt::getDatabaseTableColumnName() => null,
                'updated_at' => $seenAt,
            ]);
    }
}
