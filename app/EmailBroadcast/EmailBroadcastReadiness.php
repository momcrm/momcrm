<?php

declare(strict_types=1);

namespace App\EmailBroadcast;

use App\EmailBroadcast\Properties\Body;
use App\EmailBroadcast\Properties\SegmentId;
use App\EmailBroadcast\Properties\Subject;
use App\Segment\Actions\FindSegment;
use App\Segment\SegmentAudience;
use App\Team\Actions\FindTeam;
use Illuminate\Validation\ValidationException;

/**
 * Whether a broadcast can go out, and what is in the way when it cannot,
 * said against the part of the broadcast that needs putting right.
 */
final class EmailBroadcastReadiness
{
    /**
     * Where what is wrong with the broadcast as a whole is said.
     */
    public const string GENERAL = 'broadcast';

    /**
     * What the email itself needs before it can go to anyone, a test
     * included: broadcasts turned on, a draft, a subject and a body.
     *
     * @throws ValidationException
     */
    public static function assertWritten(EmailBroadcast $broadcast): void
    {
        if (! config()->boolean('marketing.broadcasts.enabled')) {
            throw ValidationException::withMessages([self::GENERAL => __('Broadcasts are turned off on this installation.')]);
        }

        if ($broadcast->getStatus()->toEnum() !== EmailBroadcastStatusEnum::Draft) {
            throw ValidationException::withMessages([self::GENERAL => __('Only a draft can be sent.')]);
        }

        $missing = array_filter([
            Subject::getNameForValidation() => mb_trim($broadcast->getSubject()->toString()) === '' ? __('Give the email a subject.') : null,
            Body::getNameForValidation() => mb_trim($broadcast->getBody()->toString()) === '' ? __('Write the email first.') : null,
        ]);

        if ($missing !== []) {
            throw ValidationException::withMessages($missing);
        }
    }

    /**
     * What a broadcast needs to be sent or scheduled: all of the above,
     * a segment and the team's postal address. To go out now the segment must also have someone in it
     * who can be emailed; a scheduled one is looked at when its time comes.
     *
     * @throws ValidationException
     */
    public static function assertCanSend(EmailBroadcast $broadcast, bool $now): void
    {
        self::assertWritten($broadcast);

        $segment = FindSegment::byIdForTeam($broadcast->getSegmentId()->toNullableString(), $broadcast->getTeamId()->toString());

        if ($segment->isNull()) {
            throw ValidationException::withMessages([SegmentId::getNameForValidation() => __('Pick the segment it goes to.')]);
        }

        MarketingSender::assertHasPostalAddress(FindTeam::byId($broadcast->getTeamId()->toString()), self::GENERAL);

        if ($now && SegmentAudience::counts($segment)['emailable'] === 0) {
            throw ValidationException::withMessages([SegmentId::getNameForValidation() => __('Nobody in this segment can be sent marketing emails.')]);
        }
    }
}
