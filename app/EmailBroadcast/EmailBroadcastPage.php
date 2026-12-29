<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\EmailBroadcastRecipient\Actions\FindEmailBroadcastRecipient;
use App\EmailBroadcastRecipient\EmailBroadcastRecipient;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientFeedbackEnum;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use App\Segment\Actions\FindSegment;
use App\Segment\Segment;
use App\Segment\SegmentAudience;
use App\TeamUser\Actions\FindTeamMembers;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * What the broadcast pages show: the team's broadcasts with how each went,
 * and one broadcast with the segments it could go to or the people it
 * went to.
 *
 * @phpstan-type Stats array{recipients: int, sent: int, failed: int, skipped: int, opened: int, clicked: int, bounced: int, complained: int}
 */
final class EmailBroadcastPage
{
    /**
     * How a broadcast with no recipients yet has gone.
     */
    private const array NO_STATS = ['recipients' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'opened' => 0, 'clicked' => 0, 'bounced' => 0, 'complained' => 0];

    /**
     * The team's broadcasts, the newest first, each with how it went.
     *
     * @return list<array<string, mixed>>
     */
    public static function list(string $teamId, EmailBroadcastCollection $broadcasts): array
    {
        $members = FindTeamMembers::optionsForTeam($teamId)->pluck('name', 'id');
        $segments = FindSegment::listForTeam($teamId)->mapWithKeys(fn (Segment $segment): array => [$segment->getId()->toString() => $segment->getName()->toString()]);
        $stats = FindEmailBroadcastRecipient::statsForBroadcasts(array_values($broadcasts->map(fn (EmailBroadcast $broadcast): string => $broadcast->getId()->toString())->all()));

        return array_values($broadcasts
            ->map(fn (EmailBroadcast $broadcast): array => [
                ...self::summary($broadcast),
                // Until sending begins it goes to the segment as it is now called.
                'segment_name' => $broadcast->getSegmentName()->toNullableString() ?? $segments->get($broadcast->getSegmentId()->toString()),
                'created_by_name' => $members->get($broadcast->getCreatedBy()->toString()),
                'stats' => $stats[$broadcast->getId()->toString()] ?? self::NO_STATS,
            ])
            ->all());
    }

    /**
     * One broadcast in full, with how it went.
     *
     * @return array<string, mixed>
     */
    public static function one(EmailBroadcast $broadcast): array
    {
        $id = $broadcast->getId()->toString();

        return [
            ...self::summary($broadcast),
            // Until sending begins it goes to the segment as it is now called.
            'segment_name' => $broadcast->getSegmentName()->toNullableString()
                ?? FindSegment::byIdForTeam($broadcast->getSegmentId()->toNullableString(), $broadcast->getTeamId()->toString())->getName()->toNullableString(),
            'body' => $broadcast->getBody()->toString(),
            'reply_to' => $broadcast->getReplyTo()->toNullableString(),
            'segment_id' => $broadcast->getSegmentId()->toNullableString(),
            'started_at' => $broadcast->getStartedAt()->toNullableCarbon()?->toIso8601String(),
            'stats' => FindEmailBroadcastRecipient::statsForBroadcasts([$id])[$id] ?? self::NO_STATS,
        ];
    }

    /**
     * The team's segments a broadcast can go to, by name, each with at how
     * many addresses its people can be sent marketing emails now.
     *
     * @return list<array{id: string, name: string, target_label: string, emailable: int}>
     */
    public static function segments(string $teamId): array
    {
        return array_values(FindSegment::listForTeam($teamId)
            ->map(fn (Segment $segment): array => [
                'id' => $segment->getId()->toString(),
                'name' => $segment->getName()->toString(),
                'target_label' => $segment->getTarget()->toEnum()->label(),
                'emailable' => SegmentAudience::counts($segment)['emailable'],
            ])
            ->all());
    }

    /**
     * A page of the people a broadcast went to, by address.
     *
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public static function recipients(EmailBroadcast $broadcast, EmailBroadcastRecipientStatusEnum|EmailBroadcastRecipientFeedbackEnum|null $status): LengthAwarePaginator
    {
        return FindEmailBroadcastRecipient::paginateForBroadcast($broadcast->getId()->toString(), $status)->through(self::recipient(...));
    }

    /**
     * @return array<string, mixed>
     */
    private static function recipient(EmailBroadcastRecipient $recipient): array
    {
        $feedback = $recipient->getFeedback()->toFeedbackEnum();

        return [
            'id' => $recipient->getId()->toString(),
            'email' => $recipient->getEmail()->toString(),
            'name' => $recipient->name(),
            'company' => $recipient->getCompany()->toNullableString(),
            'record_type' => $recipient->getRecordType()->toNullableString(),
            'record_id' => $recipient->getRecordId()->toNullableString(),
            'status' => $recipient->getStatus()->toEnum()->value,
            'status_label' => $recipient->getStatus()->toEnum()->label(),
            'feedback' => $feedback === null ? null : ['value' => $feedback->value, 'label' => $feedback->label(), 'explanation' => $feedback->explanation()],
            'error' => $recipient->getError()->toNullableString(),
            'sent_at' => $recipient->getSentAt()->toNullableCarbon()?->toIso8601String(),
            'opened_at' => $recipient->getOpenedAt()->toNullableCarbon()?->toIso8601String(),
            'opens' => $recipient->getOpens()->toInteger(),
            'clicked_at' => $recipient->getClickedAt()->toNullableCarbon()?->toIso8601String(),
            'clicks' => $recipient->getClicks()->toInteger(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function summary(EmailBroadcast $broadcast): array
    {
        return [
            'id' => $broadcast->getId()->toString(),
            'subject' => $broadcast->getSubject()->toString(),
            'status' => $broadcast->getStatus()->toEnum()->value,
            'status_label' => $broadcast->getStatus()->toEnum()->label(),
            'segment_name' => $broadcast->getSegmentName()->toNullableString(),
            'scheduled_at' => $broadcast->getScheduledAt()->toNullableCarbon()?->toIso8601String(),
            'finished_at' => $broadcast->getFinishedAt()->toNullableCarbon()?->toIso8601String(),
            'updated_at' => $broadcast->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
        ];
    }
}
