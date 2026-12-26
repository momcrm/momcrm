<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Jobs\SendEmailBroadcastBatchJob;
use App\EmailBroadcast\MarketingSender;
use App\EmailBroadcast\Properties\Status;
use App\EmailBroadcastRecipient\Actions\AddEmailBroadcastRecipients;
use App\EmailBroadcastRecipient\Actions\FindEmailBroadcastRecipient;
use App\Segment\Actions\FindSegment;
use App\Segment\SegmentAudience;
use App\Segment\SegmentTargetEnum;
use App\Shared\MorphMapKeyEnum;
use App\Team\Actions\FindTeam;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Begins sending a draft or scheduled broadcast. Its recipients are picked
 * now: everyone in its segment who has an address and has not
 * unsubscribed, each address once. The emails then go out from the queue,
 * a batch at a time.
 *
 * A broadcast whose segment has since been deleted goes back to being a
 * draft, as there is nobody to send it to. One that turns out to have no
 * recipients is done at once.
 */
final readonly class StartEmailBroadcast
{
    public function __construct(
        private EmailBroadcast $broadcast,
    ) {}

    public function __invoke(): EmailBroadcast
    {
        if (! in_array($this->broadcast->getStatus()->toEnum(), [EmailBroadcastStatusEnum::Draft, EmailBroadcastStatusEnum::Scheduled], true)) {
            return $this->broadcast;
        }

        $team = FindTeam::byId($this->broadcast->getTeamId()->toString());

        // A scheduled broadcast waits while the team is suspended or has no postal address.
        if ($team->isSuspended() || ! MarketingSender::hasPostalAddress($team)) {
            return $this->broadcast;
        }

        $id = $this->broadcast->getId()->toString();
        $segment = FindSegment::byIdForTeam($this->broadcast->getSegmentId()->toNullableString(), $this->broadcast->getTeamId()->toString());

        if ($segment->isNull()) {
            return UpdateEmailBroadcast::fromEmailBroadcast(
                $this->broadcast->setStatus(EmailBroadcastStatusEnum::Draft)->setScheduledAt(null),
            );
        }

        $started = DB::transaction(function () use ($id, $segment): bool {
            // Taken in one update, so a broadcast started twice at once begins once.
            $taken = EmailBroadcastEloquentModel::query()
                ->withoutGlobalScopes()
                ->whereKey($id)
                ->whereIn(Status::getDatabaseTableColumnName(), [EmailBroadcastStatusEnum::Draft->value, EmailBroadcastStatusEnum::Scheduled->value])
                ->update([Status::getDatabaseTableColumnName() => EmailBroadcastStatusEnum::Sending->value]);

            if ($taken !== 1) {
                return false;
            }

            $recordType = $segment->getTarget()->toEnum() === SegmentTargetEnum::Contact ? MorphMapKeyEnum::Contact : MorphMapKeyEnum::Lead;

            SegmentAudience::eachEmailable(
                $segment,
                fn (array $people) => AddEmailBroadcastRecipients::fromPeople($this->broadcast, $recordType, $people),
            );

            return true;
        });

        if (! $started) {
            return FindEmailBroadcast::byId($id);
        }

        $now = CarbonImmutable::now();
        $hasRecipients = FindEmailBroadcastRecipient::hasPending($id);

        $broadcast = UpdateEmailBroadcast::fromEmailBroadcast(
            $this->broadcast
                ->setStatus($hasRecipients ? EmailBroadcastStatusEnum::Sending : EmailBroadcastStatusEnum::Sent)
                ->setSegmentName($segment->getName()->toString())
                ->setStartedAt($now)
                ->setFinishedAt($hasRecipients ? null : $now),
        );

        if ($hasRecipients) {
            SendEmailBroadcastBatchJob::dispatch($id);
        }

        return $broadcast;
    }

    public static function fromEmailBroadcast(EmailBroadcast $broadcast): EmailBroadcast
    {
        return new self($broadcast)->handle();
    }

    public function handle(): EmailBroadcast
    {
        return $this->__invoke();
    }

    public function execute(): EmailBroadcast
    {
        return $this->__invoke();
    }
}
