<?php

declare(strict_types=1);

namespace App\EmailSequence;

use App\EmailBroadcast\MarketingSender;
use App\EmailSequence\Properties\SegmentId;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\Segment\Actions\FindSegment;
use App\Team\Actions\FindTeam;
use Illuminate\Validation\ValidationException;

/**
 * Whether a sequence is fit to be turned on, said in words for whoever
 * asked. What is wrong with its segment is said beside the segment; the
 * rest is about the sequence as a whole.
 */
final class EmailSequenceReadiness
{
    /**
     * Where what is wrong with the sequence as a whole is said.
     */
    public const string GENERAL = 'sequence';

    /**
     * @throws ValidationException
     */
    public static function assertEnabled(): void
    {
        if (! config()->boolean('marketing.broadcasts.enabled')) {
            throw ValidationException::withMessages([self::GENERAL => __('Marketing emails are turned off on this installation.')]);
        }
    }

    /**
     * A sequence can be turned on when marketing emails are on, it has a
     * segment for people to come from and at least one email to send them,
     * and the team has a postal address to put in it.
     *
     * @throws ValidationException
     */
    public static function assertCanTurnOn(EmailSequence $sequence): void
    {
        self::assertEnabled();

        if (FindSegment::byIdForTeam($sequence->getSegmentId()->toNullableString(), $sequence->getTeamId()->toString())->isNull()) {
            throw ValidationException::withMessages([SegmentId::getNameForValidation() => __('Pick the segment whose people go through it.')]);
        }

        if (FindEmailSequenceStep::countForSequence($sequence->getId()->toString()) === 0) {
            throw ValidationException::withMessages([self::GENERAL => __('Add at least one email first.')]);
        }

        MarketingSender::assertHasPostalAddress(FindTeam::byId($sequence->getTeamId()->toString()), self::GENERAL);
    }
}
