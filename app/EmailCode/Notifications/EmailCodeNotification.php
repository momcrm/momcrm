<?php

declare(strict_types=1);

namespace App\EmailCode\Notifications;

use App\EmailCode\Actions\CreateEmailCode;
use App\EmailCode\EmailCodePurposeEnum;
use App\Inbox\InboxMail;
use App\Shared\BrandedMailMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails a short-lived code that proves the person owns the address. A code
 * for a team's customer portal comes from the team.
 */
final class EmailCodeNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly EmailCodePurposeEnum $purpose,
        public readonly ?string $teamName = null,
        public readonly ?string $teamLogoUrl = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = CreateEmailCode::MINUTES_VALID;

        $mail = new BrandedMailMessage;

        if ($this->teamName !== null) {
            $mail->sentBy($this->teamName, $this->teamLogoUrl);
        }

        return $mail
            ->subject(__('Your :sender code is :code', ['sender' => $this->teamName ?? 'MomCRM', 'code' => $this->code]))
            ->greeting(match ($this->purpose) {
                EmailCodePurposeEnum::ChangeEmail => __('Confirm your new email address'),
                EmailCodePurposeEnum::Confirm => __('Confirm it\'s you'),
                EmailCodePurposeEnum::SignIn => __('Your sign-in code'),
            })
            ->highlight(
                __('Your code'),
                $this->code,
                __('Works for :minutes minutes, and only once.', ['minutes' => $minutes]),
                isCode: true,
            )
            ->line($this->teamName !== null ? __("Enter it to open :team's company portal.", ['team' => InboxMail::plain($this->teamName)]) : match ($this->purpose) {
                EmailCodePurposeEnum::ChangeEmail => __('Enter it in MomCRM to make this your email address there.'),
                EmailCodePurposeEnum::Confirm => __('Enter it in MomCRM to confirm it\'s you.'),
                EmailCodePurposeEnum::SignIn => __('Enter it in MomCRM to continue.'),
            })
            ->line(__("Didn't ask for a code? You can ignore this email. Nobody can sign in without it."));
    }
}
