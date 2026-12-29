<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Ses;

use App\EmailBroadcast\EmailFeedbackEnum;
use App\EmailBroadcastRecipient\Actions\MarkEmailBroadcastRecipient;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Actions\SaveEmailPreference;
use App\EmailPreference\EmailPreference;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\EmailPreference\EmailPreferenceStatusEnum;
use App\EmailSequenceSend\Actions\MarkEmailSequenceSend;
use App\Shared\Types;
use App\Team\Actions\FindTeam;
use Illuminate\Support\Str;

/**
 * Takes what Amazon SES reports about a marketing email. An address that
 * does not exist, or whose owner reported the email as spam, gets no more
 * marketing emails from the team that sent it, and the broadcast or
 * sequence it was part of shows what became of it.
 */
final class TakeSesFeedback
{
    /**
     * @param  array<string, mixed>  $event  as SES publishes it for a configuration set
     */
    public static function fromEvent(array $event): void
    {
        $teamId = Types::nullableString(data_get($event, 'mail.tags.'.SesMarketing::TEAM_TAG.'.0'));

        if ($teamId === null || ! Str::isUuid($teamId) || FindTeam::byId($teamId)->isNull()) {
            return;
        }

        [$source, $addresses] = match (data_get($event, 'eventType')) {
            // A full mailbox and the like may pass, so only a lasting bounce counts.
            'Bounce' => data_get($event, 'bounce.bounceType') === 'Permanent'
                ? [EmailPreferenceSourceEnum::Bounce, data_get($event, 'bounce.bouncedRecipients.*.emailAddress')]
                : [null, []],
            // A mail service also reports when someone says an email was not spam.
            'Complaint' => data_get($event, 'complaint.complaintFeedbackType') !== 'not-spam'
                ? [EmailPreferenceSourceEnum::Complaint, data_get($event, 'complaint.complainedRecipients.*.emailAddress')]
                : [null, []],
            default => [null, []],
        };

        if ($source === null || ! is_array($addresses)) {
            return;
        }

        $recipientId = data_get($event, 'mail.tags.'.SesMarketing::RECIPIENT_TAG.'.0');

        if (is_string($recipientId) && Str::isUuid($recipientId)) {
            $feedback = $source === EmailPreferenceSourceEnum::Complaint ? EmailFeedbackEnum::Complained : EmailFeedbackEnum::Bounced;

            // It is one or the other: no id is both.
            MarkEmailBroadcastRecipient::feedback($recipientId, $teamId, $feedback);
            MarkEmailSequenceSend::feedback($recipientId, $teamId, $feedback);
        }

        foreach ($addresses as $address) {
            if (is_string($address)) {
                self::stop($teamId, $address, $source);
            }
        }
    }

    private static function stop(string $teamId, string $address, EmailPreferenceSourceEnum $source): void
    {
        $preference = FindEmailPreference::forAddress($teamId, $address);

        // A complaint is the person's own word, so it stands over a bounce or the team's.
        if ($preference->isUnsubscribed() && ($source === EmailPreferenceSourceEnum::Bounce || $preference->isUnsubscribedByPerson())) {
            return;
        }

        if ($preference->isNull()) {
            $preference = EmailPreference::new()->setTeamId($teamId)->setEmail($address);
        }

        if ($preference->getEmail()->isNotNull()) {
            SaveEmailPreference::fromEmailPreference($preference->markAs(EmailPreferenceStatusEnum::Unsubscribed, $source));
        }
    }
}
