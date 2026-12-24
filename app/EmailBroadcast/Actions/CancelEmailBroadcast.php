<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcastRecipient\Actions\MarkEmailBroadcastRecipient;
use Carbon\CarbonImmutable;

/**
 * Stops a broadcast. One that is scheduled goes back to being a draft, to
 * be changed or scheduled again. One that is going out stops where it is:
 * the emails already sent cannot be taken back, and whoever was still
 * waiting is skipped. Any other broadcast is left as it is.
 */
final readonly class CancelEmailBroadcast
{
    public function __construct(
        private EmailBroadcast $broadcast,
    ) {}

    public function __invoke(): EmailBroadcast
    {
        return match ($this->broadcast->getStatus()->toEnum()) {
            EmailBroadcastStatusEnum::Scheduled => UpdateEmailBroadcast::fromEmailBroadcast(
                $this->broadcast->setStatus(EmailBroadcastStatusEnum::Draft)->setScheduledAt(null),
            ),
            EmailBroadcastStatusEnum::Sending => $this->stop(),
            default => $this->broadcast,
        };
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

    private function stop(): EmailBroadcast
    {
        // The status first: a batch that is going out stops at its next recipient once it sees it.
        $broadcast = UpdateEmailBroadcast::fromEmailBroadcast(
            $this->broadcast->setStatus(EmailBroadcastStatusEnum::Cancelled)->setFinishedAt(CarbonImmutable::now()),
        );

        MarkEmailBroadcastRecipient::pendingAsSkipped($broadcast->getId()->toString(), (string) __('The broadcast was cancelled before it reached them.'));

        return $broadcast;
    }
}
