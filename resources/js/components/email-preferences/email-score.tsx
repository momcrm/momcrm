import { cn } from '@/lib/utils';

/**
 * What a list can be narrowed to by email score: a score of at least so
 * much, or none at all.
 */
export const EMAIL_SCORE_FILTER_CHOICES = [
    { value: '1', label: 'Any score' },
    { value: '5', label: '5 or more' },
    { value: '10', label: '10 or more' },
    { value: '25', label: '25 or more' },
    { value: '50', label: '50 or more' },
    { value: 'none', label: 'No score' },
];

/** How the email score is earned, for a hint beside it. */
export const EMAIL_SCORE_HINT =
    'Points earned by opening your marketing emails and following links in them.';

/**
 * An address's email score: the points it has earned by opening the
 * team's marketing emails and following links in them. Nought is shown
 * faintly, as nothing to remark on.
 */
export default function EmailScore({
    score,
    className,
}: {
    score: number;
    className?: string;
}) {
    return (
        <span
            title={EMAIL_SCORE_HINT}
            className={cn(
                'tabular-nums',
                score === 0 && 'text-muted-foreground',
                className,
            )}
        >
            {score}
        </span>
    );
}
