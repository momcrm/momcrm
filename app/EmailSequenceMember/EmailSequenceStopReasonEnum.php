<?php

declare(strict_types=1);

namespace App\EmailSequenceMember;

use App\Shared\Traits\Enum;
use App\Shared\Traits\EnumOptions;

/**
 * Why someone was stopped before the end of a sequence. Those who left
 * the segment or unsubscribed carry on from where they were if they come
 * back; someone a team member took out does not.
 */
enum EmailSequenceStopReasonEnum: string
{
    use Enum;
    use EnumOptions;

    case Left = 'left';
    case Unsubscribed = 'unsubscribed';
    case Removed = 'removed';

    public function label(): string
    {
        return match ($this) {
            self::Left => 'No longer in the segment, or cannot be emailed',
            self::Unsubscribed => 'Unsubscribed',
            self::Removed => 'Taken out by your team',
        };
    }

    /**
     * Whether they carry on when they are found in the segment again.
     */
    public function resumes(): bool
    {
        return $this !== self::Removed;
    }
}
