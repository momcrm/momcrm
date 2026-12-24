<?php

declare(strict_types=1);

namespace App\EmailSequenceStep;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Who of the people reaching a step are sent it. A condition is either
 * about an earlier email of the sequence, or about the person's email
 * score.
 */
enum EmailSequenceStepConditionEnum: string
{
    use Enum;
    use EnumOptions;

    case Opened = 'opened';
    case NotOpened = 'not_opened';
    case Clicked = 'clicked';
    case NotClicked = 'not_clicked';
    case ScoreAtLeast = 'score_at_least';
    case ScoreBelow = 'score_below';

    public function label(): string
    {
        return match ($this) {
            self::Opened => 'Opened an earlier email',
            self::NotOpened => 'Did not open an earlier email',
            self::Clicked => 'Followed a link in an earlier email',
            self::NotClicked => 'Followed no link in an earlier email',
            self::ScoreAtLeast => 'Email score is at least',
            self::ScoreBelow => 'Email score is below',
        };
    }

    /**
     * Whether it is about an earlier email of the sequence.
     */
    public function needsStep(): bool
    {
        return ! $this->needsScore();
    }

    /**
     * Whether it is about the person's email score.
     */
    public function needsScore(): bool
    {
        return $this === self::ScoreAtLeast || $this === self::ScoreBelow;
    }

    /**
     * The conditions about an earlier email, as validation rules name them.
     */
    public static function aboutStep(): string
    {
        return implode(',', array_map(fn (self $case): string => $case->value, array_filter(self::cases(), fn (self $case): bool => $case->needsStep())));
    }

    /**
     * The conditions about the email score, as validation rules name them.
     */
    public static function aboutScore(): string
    {
        return implode(',', array_map(fn (self $case): string => $case->value, array_filter(self::cases(), fn (self $case): bool => $case->needsScore())));
    }
}
