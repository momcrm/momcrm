<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Mail;

use App\Shared\Types;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;

/**
 * What broadcasts and sequences are sent through, and the address they come
 * from: the ones set for marketing emails, or else the app's own.
 */
final class MarketingMailer
{
    public static function get(): Mailer
    {
        return Mail::mailer(Types::nullableString(config('marketing.mail.mailer')));
    }

    public static function fromAddress(): string
    {
        return Types::nullableString(config('marketing.mail.from')) ?? config()->string('mail.from.address');
    }
}
