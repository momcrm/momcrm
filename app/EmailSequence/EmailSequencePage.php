<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\EmailBroadcast\EmailFeedbackEnum;
use App\EmailSequenceMember\Actions\FindEmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use App\EmailSequenceSend\Actions\FindEmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSend;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStep;
use App\Segment\Actions\FindSegment;
use App\Segment\Segment;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Sequences as the pages show them.
 */
final class EmailSequencePage
{
    /**
     * How many people a sequence nobody has joined has had.
     */
    private const array NOBODY = ['total' => 0, 'active' => 0, 'finished' => 0, 'stopped' => 0];

    /**
     * The team's sequences by name, each with how many emails it has and
     * how its people are getting on.
     *
     * @return list<array<string, mixed>>
     */
    public static function list(string $teamId, EmailSequenceCollection $sequences): array
    {
        $ids = array_values($sequences->map(fn (EmailSequence $sequence): string => $sequence->getId()->toString())->all());
        $segments = FindSegment::listForTeam($teamId)->mapWithKeys(fn (Segment $segment): array => [$segment->getId()->toString() => $segment->getName()->toString()]);
        $steps = FindEmailSequenceStep::countsForSequences($ids);
        $people = FindEmailSequenceMember::countsForSequences($ids);

        return array_values($sequences
            ->map(fn (EmailSequence $sequence): array => [
                ...self::summary($sequence),
                'segment_name' => $segments->get($sequence->getSegmentId()->toString()),
                'steps' => $steps[$sequence->getId()->toString()] ?? 0,
                'people' => $people[$sequence->getId()->toString()] ?? self::NOBODY,
            ])
            ->all());
    }

    /**
     * One sequence in full: its emails in order, each with how it has
     * gone, and how its people are getting on.
     *
     * @return array<string, mixed>
     */
    public static function one(EmailSequence $sequence): array
    {
        $id = $sequence->getId()->toString();
        $stats = FindEmailSequenceSend::statsForSequence($id);

        return [
            ...self::summary($sequence),
            'reply_to' => $sequence->getReplyTo()->toNullableString(),
            'segment_id' => $sequence->getSegmentId()->toNullableString(),
            'segment_name' => FindSegment::byIdForTeam($sequence->getSegmentId()->toNullableString(), $sequence->getTeamId()->toString())->getName()->toNullableString(),
            'checked_at' => $sequence->getCheckedAt()->toNullableCarbon()?->toIso8601String(),
            'people' => FindEmailSequenceMember::countsForSequences([$id])[$id] ?? self::NOBODY,
            'steps' => array_values(FindEmailSequenceStep::listForSequence($id)
                ->map(fn (EmailSequenceStep $step): array => [
                    'id' => $step->getId()->toString(),
                    'delay_minutes' => $step->getDelayMinutes()->toInteger(),
                    'subject' => $step->getSubject()->toString(),
                    'body' => $step->getBody()->toString(),
                    // Who of the people reaching it are sent it; null for everyone.
                    'condition' => $step->getCondition()->toNullableEnum()?->value,
                    'condition_step_id' => $step->getConditionStepId()->toNullableString(),
                    'condition_score' => $step->getConditionScore()->toNullableInteger(),
                    'stats' => $stats[$step->getId()->toString()] ?? ['sent' => 0, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 0, 'complained' => 0],
                    // A step that has come to someone stays: people are kept by how many they have been through.
                    'has_gone' => array_key_exists($step->getId()->toString(), $stats),
                ])
                ->all()),
        ];
    }

    /**
     * A page of a sequence's people by address, narrowed when asked to: to
     * a status, or to those with an email that bounced or was reported as
     * spam.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public static function members(EmailSequence $sequence, EmailSequenceMemberStatusEnum|EmailFeedbackEnum|null $status): LengthAwarePaginator
    {
        $sequenceId = $sequence->getId()->toString();
        $members = FindEmailSequenceMember::paginateForSequence($sequenceId, $status);
        $sends = FindEmailSequenceSend::withFeedbackForMembers(array_values(array_map(fn (EmailSequenceMember $member): string => $member->getId()->toString(), $members->items())));
        $steps = $sends === [] ? [] : array_values(FindEmailSequenceStep::listForSequence($sequenceId)->map(fn (EmailSequenceStep $step): string => $step->getId()->toString())->all());

        return $members->through(fn (EmailSequenceMember $member): array => self::member(
            $member,
            self::feedback($sends[$member->getId()->toString()] ?? EmailSequenceSend::new(), $steps),
        ));
    }

    /**
     * What came back about an email, and which of the sequence's emails it
     * is, counted from one; null when nothing did.
     *
     * @param  list<string>  $steps  the ids of the sequence's steps in order
     * @return array{value: string, label: string, explanation: string, email: int}|null
     */
    private static function feedback(EmailSequenceSend $send, array $steps): ?array
    {
        $feedback = $send->getFeedback()->toFeedbackEnum();

        return $feedback === null ? null : [
            'value' => $feedback->value,
            'label' => $feedback->label(),
            'explanation' => $feedback->explanation(),
            'email' => (int) array_search($send->getStepId()->toString(), $steps, true) + 1,
        ];
    }

    /**
     * @param  array{value: string, label: string, explanation: string, email: int}|null  $feedback
     * @return array<string, mixed>
     */
    private static function member(EmailSequenceMember $member, ?array $feedback): array
    {
        return [
            'id' => $member->getId()->toString(),
            'email' => $member->getEmail()->toString(),
            'name' => $member->name(),
            'company' => $member->getCompany()->toNullableString(),
            'record_type' => $member->getRecordType()->toNullableString(),
            'record_id' => $member->getRecordId()->toNullableString(),
            'status' => $member->getStatus()->toEnum()->value,
            'status_label' => $member->getStatus()->toEnum()->label(),
            'stop_reason' => $member->getStatus()->toEnum() === EmailSequenceMemberStatusEnum::Stopped ? $member->getStopReason()->toNullableEnum()?->label() : null,
            'feedback' => $feedback,
            'emails_had' => $member->getPosition()->toInteger(),
            'next_send_at' => $member->getStatus()->toEnum() === EmailSequenceMemberStatusEnum::Active ? $member->getNextSendAt()->toNullableCarbon()?->toIso8601String() : null,
            'joined_at' => $member->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function summary(EmailSequence $sequence): array
    {
        return [
            'id' => $sequence->getId()->toString(),
            'name' => $sequence->getName()->toString(),
            'status' => $sequence->getStatus()->toEnum()->value,
            'status_label' => $sequence->getStatus()->toEnum()->label(),
            'started_at' => $sequence->getStartedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }
}
