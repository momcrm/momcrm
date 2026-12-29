<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Actions;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcast\MarketingSender;
use App\EmailBroadcast\Ses\SesTenant;
use App\EmailBroadcastRecipient\Actions\FindEmailBroadcastRecipient;
use App\EmailBroadcastRecipient\Actions\MarkEmailBroadcastRecipient;
use App\EmailBroadcastRecipient\EmailBroadcastRecipient;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Actions\SaveEmailPreference;
use App\EmailPreference\EmailPreference;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Address;
use Throwable;

/**
 * Sends a broadcast that is going out to its next recipients: as many as
 * may go in a minute, or as many as there is time for. When nobody is
 * left waiting the broadcast is done.
 *
 * Each recipient is taken before their email is handed to the mail server
 * and is never tried a second time, whatever happens, so nobody gets the
 * same email twice. Someone who unsubscribed after the recipients were
 * picked is skipped. Nothing is sent while the team is suspended or
 * has no postal address, broadcasts are turned off, or while Amazon SES has the team paused; the
 * broadcast waits.
 */
final readonly class SendEmailBroadcastBatch
{
    /**
     * How long a batch keeps starting new emails. It leaves the last one
     * time to go before the job that runs the batch is out of time.
     */
    private const int SECONDS = 45;

    /**
     * How many waiting recipients are read at once.
     */
    private const int CHUNK = 20;

    public function __construct(
        private string $broadcastId,
    ) {}

    /**
     * @return int how many emails were handed to the mail server
     */
    public function __invoke(): int
    {
        $broadcast = FindEmailBroadcast::byId($this->broadcastId);
        $team = FindTeam::byId($broadcast->getTeamId()->toNullableString());

        if (! self::isGoingOut($broadcast) || $team->isNull() || $team->isSuspended() || ! MarketingSender::hasPostalAddress($team) || ! config()->boolean('marketing.broadcasts.enabled')) {
            return 0;
        }

        MarkEmailBroadcastRecipient::interruptedAsFailed($this->broadcastId);

        // Asked before anyone is taken: while the team may not send, everyone waits.
        if (! SesTenant::canSend($team->getId()->toString())) {
            return 0;
        }

        $limit = max(1, config()->integer('marketing.broadcasts.per_minute'));
        $until = CarbonImmutable::now()->addSeconds(self::SECONDS);
        $sent = 0;

        while ($sent < $limit && CarbonImmutable::now()->isBefore($until)) {
            $recipients = FindEmailBroadcastRecipient::nextPending($this->broadcastId, min(self::CHUNK, $limit - $sent));

            // Looked at again each time round, so cancelling stops a batch that is running.
            if ($recipients->count() === 0 || ! self::isGoingOut(FindEmailBroadcast::byId($this->broadcastId))) {
                break;
            }

            foreach ($recipients as $recipient) {
                if (CarbonImmutable::now()->isAfter($until)) {
                    break 2;
                }

                $sent += $this->send($broadcast, $team, $recipient) ? 1 : 0;
            }
        }

        if (! FindEmailBroadcastRecipient::hasPending($this->broadcastId)) {
            $this->finish();
        }

        return $sent;
    }

    public static function forBroadcast(string $broadcastId): int
    {
        return new self($broadcastId)->handle();
    }

    public function handle(): int
    {
        return $this->__invoke();
    }

    public function execute(): int
    {
        return $this->__invoke();
    }

    private static function isGoingOut(EmailBroadcast $broadcast): bool
    {
        return $broadcast->isNotNull() && $broadcast->getStatus()->toEnum() === EmailBroadcastStatusEnum::Sending;
    }

    /**
     * @return bool whether the email was handed to the mail server
     */
    private function send(EmailBroadcast $broadcast, Team $team, EmailBroadcastRecipient $recipient): bool
    {
        if (! MarkEmailBroadcastRecipient::claim($recipient)) {
            return false;
        }

        $teamId = $team->getId()->toString();
        $email = $recipient->getEmail()->toString();

        try {
            $preference = FindEmailPreference::forAddress($teamId, $email);

            if ($preference->isUnsubscribed()) {
                MarkEmailBroadcastRecipient::skipped($recipient, (string) __('They unsubscribed before it was sent.'));

                return false;
            }

            // Their preferences page is what the email's unsubscribe link opens, so they need one.
            if ($preference->isNull()) {
                $preference = SaveEmailPreference::fromEmailPreference(EmailPreference::new()->setTeamId($teamId)->setEmail($email));
            }

            $token = $preference->getToken()->toString();

            MarketingMailer::get()->to(new Address($email, $recipient->name()))->send(new EmailBroadcastMail(
                email: EmailBroadcastContent::for(
                    $broadcast,
                    $team,
                    $recipient->toPerson(),
                    route('email-preferences.show', $token),
                    $recipient->getToken()->toString(),
                ),
                sender: $team->getName()->toString(),
                teamId: $team->getId()->toString(),
                replyToAddress: $broadcast->getReplyTo()->toNullableString(),
                oneClickUrl: route('email-preferences.unsubscribe', $token),
                recipientId: $recipient->getId()->toString(),
            ));
        } catch (Throwable $exception) {
            report($exception);
            MarkEmailBroadcastRecipient::failed($recipient, (string) __('The mail server did not take this email.'));

            return false;
        }

        MarkEmailBroadcastRecipient::sent($recipient);

        return true;
    }

    /**
     * Done, unless it was cancelled meanwhile.
     */
    private function finish(): void
    {
        $broadcast = FindEmailBroadcast::byId($this->broadcastId);

        if (self::isGoingOut($broadcast)) {
            UpdateEmailBroadcast::fromEmailBroadcast(
                $broadcast->setStatus(EmailBroadcastStatusEnum::Sent)->setFinishedAt(CarbonImmutable::now()),
            );
        }
    }
}
