<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcast\Ses\SesTenant;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Actions\SaveEmailPreference;
use App\EmailPreference\EmailPreference;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceStatusEnum;
use App\EmailSequenceMember\Actions\FindEmailSequenceMember;
use App\EmailSequenceMember\Actions\MarkEmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceStopReasonEnum;
use App\EmailSequenceSend\Actions\MarkEmailSequenceSend;
use App\EmailSequenceSend\Actions\StartEmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendStatusEnum;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepCondition;
use App\Team\Team;
use Carbon\CarbonImmutable;
use Illuminate\Mail\Mailables\Address;
use Throwable;

/**
 * Sends a sequence's next emails: to the people whose next step is due,
 * the longest waiting first, as many as may go in a minute or as there is
 * time for. The rest wait for the next minute.
 *
 * Each person is moved on to the step after before their email is handed
 * to the mail server, and a step is never tried a second time, whatever
 * happens, so nobody gets the same email twice. Someone who has
 * unsubscribed is stopped instead of sent to, and someone a step's
 * condition does not hold for passes it by.
 */
final readonly class SendEmailSequenceBatch
{
    /**
     * How long a batch keeps starting new emails. It leaves the last one,
     * and the look at the segment that may follow, time before the job
     * that runs them is out of time.
     */
    private const int SECONDS = 30;

    /**
     * How many people are read at once.
     */
    private const int CHUNK = 20;

    public function __construct(
        private EmailSequence $sequence,
        private Team $team,
    ) {}

    /**
     * @return int how many emails were handed to the mail server
     */
    public function __invoke(): int
    {
        $sequenceId = $this->sequence->getId()->toString();
        $steps = array_values(FindEmailSequenceStep::listForSequence($sequenceId)->all());
        $limit = max(1, config()->integer('marketing.broadcasts.per_minute'));
        $until = CarbonImmutable::now()->addSeconds(self::SECONDS);
        $sent = 0;

        MarkEmailSequenceSend::interruptedAsFailed($sequenceId);

        // Asked before anyone is moved on: while the team may not send, everyone waits.
        if (! SesTenant::canSend($this->team->getId()->toString())) {
            return 0;
        }

        while ($sent < $limit && CarbonImmutable::now()->isBefore($until)) {
            $members = FindEmailSequenceMember::due($sequenceId, min(self::CHUNK, $limit - $sent));

            // Looked at again each time round, so pausing stops a batch that is running.
            if ($members->count() === 0 || FindEmailSequence::byId($sequenceId)->getStatus()->toEnum() !== EmailSequenceStatusEnum::Active) {
                break;
            }

            foreach ($members as $member) {
                if (CarbonImmutable::now()->isAfter($until)) {
                    break 2;
                }

                $position = $member->getPosition()->toInteger();
                $sent += $this->send($member, $steps[$position] ?? EmailSequenceStep::new(), $steps[$position + 1] ?? EmailSequenceStep::new()) ? 1 : 0;
            }
        }

        return $sent;
    }

    public static function forSequence(EmailSequence $sequence, Team $team): int
    {
        return new self($sequence, $team)->handle();
    }

    public function handle(): int
    {
        return $this->__invoke();
    }

    public function execute(): int
    {
        return $this->__invoke();
    }

    /**
     * Whatever happens here, the person is no longer due: they were sent
     * to, stopped, finished, passed the step by or were moved on. That is what lets the batch ask
     * for who is due again without meeting them twice.
     *
     * @return bool whether the email was handed to the mail server
     */
    private function send(EmailSequenceMember $member, EmailSequenceStep $step, EmailSequenceStep $next): bool
    {
        // The step they were waiting for is not there: the sequence got shorter.
        if ($step->isNull()) {
            MarkEmailSequenceMember::finished($member);

            return false;
        }

        $teamId = $this->team->getId()->toString();
        $email = $member->getEmail()->toString();
        $preference = FindEmailPreference::forAddress($teamId, $email);

        if ($preference->isUnsubscribed()) {
            MarkEmailSequenceMember::stopped($member, EmailSequenceStopReasonEnum::Unsubscribed);

            return false;
        }

        // The step is not for them: they pass it by and wait for the one after.
        if (! EmailSequenceStepCondition::holds($step, $member)) {
            StartEmailSequenceSend::for($member, $step, $next, EmailSequenceSendStatusEnum::Skipped);

            return false;
        }

        $send = StartEmailSequenceSend::for($member, $step, $next);

        if ($send->isNull()) {
            return false;
        }

        try {
            // Their preferences page is what the email's unsubscribe link opens, so they need one.
            if ($preference->isNull()) {
                $preference = SaveEmailPreference::fromEmailPreference(EmailPreference::new()->setTeamId($teamId)->setEmail($email));
            }

            $token = $preference->getToken()->toString();

            MarketingMailer::get()->to(new Address($email, $member->name()))->send(new EmailBroadcastMail(
                email: EmailBroadcastContent::of(
                    $step->getSubject()->toString(),
                    $step->getBody()->toString(),
                    $this->team,
                    $member->toPerson(),
                    route('email-preferences.show', $token),
                    $send->getToken()->toString(),
                ),
                sender: $this->team->getName()->toString(),
                teamId: $this->team->getId()->toString(),
                replyToAddress: $this->sequence->getReplyTo()->toNullableString(),
                oneClickUrl: route('email-preferences.unsubscribe', $token),
                recipientId: $send->getId()->toString(),
            ));
        } catch (Throwable $exception) {
            report($exception);
            MarkEmailSequenceSend::failed($send, (string) __('The mail server did not take this email.'));

            return false;
        }

        MarkEmailSequenceSend::sent($send);

        return true;
    }
}
