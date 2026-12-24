<?php

declare(strict_types=1);

namespace App\EmailPreference;

use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Actions\SaveEmailPreference;
use App\EmailPreference\Properties\Status;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * What a team member may do about the marketing emails of a lead or a
 * contact, from that record's page: unsubscribe them, subscribe them, or
 * get the link to their own preferences page. Someone who unsubscribed
 * themselves can only subscribe again themselves, from that link.
 */
final class StaffEmailPreference
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            Status::getNameForValidation() => ['required', Rule::enum(EmailPreferenceStatusEnum::class)],
        ];
    }

    /**
     * Sets the status of the address on the team member's word.
     *
     * @throws ValidationException When the record has no address, or the person unsubscribed themselves.
     */
    public static function set(string $teamId, ?string $email, EmailPreferenceStatusEnum $status, ?string $userId): EmailPreference
    {
        $preference = self::forAddress($teamId, $email);

        if ($status === EmailPreferenceStatusEnum::Subscribed && $preference->isUnsubscribedByPerson()) {
            throw ValidationException::withMessages([
                Status::getNameForValidation() => __('They unsubscribed themselves or reported an email as spam, so only they can subscribe again. Send them their preferences link.'),
            ]);
        }

        if ($preference->getStatus()->toNullableEnum() === $status) {
            return $preference;
        }

        return SaveEmailPreference::fromEmailPreference($preference->markAs($status, EmailPreferenceSourceEnum::Staff, $userId));
    }

    /**
     * The address of the person's own preferences page, made the first time
     * it is asked for.
     *
     * @throws ValidationException When the record has no address.
     */
    public static function link(string $teamId, ?string $email): string
    {
        $preference = self::forAddress($teamId, $email);

        if ($preference->getId()->isNull()) {
            $preference = SaveEmailPreference::fromEmailPreference($preference);
        }

        return route('email-preferences.show', $preference->getToken()->toString());
    }

    /**
     * The address's preference, or a new one for it that is not saved yet.
     *
     * @throws ValidationException When there is no address.
     */
    private static function forAddress(string $teamId, ?string $email): EmailPreference
    {
        $preference = FindEmailPreference::forAddress($teamId, $email);

        if ($preference->isNotNull()) {
            return $preference;
        }

        $preference = EmailPreference::new()->setTeamId($teamId)->setEmail($email);

        if ($preference->getEmail()->isNull()) {
            throw ValidationException::withMessages([
                Status::getNameForValidation() => __('Add an email address first.'),
            ]);
        }

        return $preference;
    }
}
