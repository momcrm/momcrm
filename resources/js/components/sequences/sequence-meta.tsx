import SoftBadge from '@/components/soft-badge';

export type SequenceStatus = 'draft' | 'active' | 'paused';

/** How the people of a sequence are getting on. */
export type SequencePeople = {
    /** Everyone who has ever joined it. */
    total: number;
    /** Still going through it. */
    active: number;
    finished: number;
    /** Stopped before the end: they left the segment, unsubscribed or were taken out. */
    stopped: number;
};

/** A sequence as the list shows it. */
export type SequenceSummary = {
    id: string;
    name: string;
    status: SequenceStatus;
    status_label: string;
    /** Null until a segment is picked, or once it was deleted. */
    segment_name: string | null;
    /** When it was first turned on. */
    started_at: string | null;
    people: SequencePeople;
};

/** How one email of a sequence has gone. */
export type StepStats = {
    sent: number;
    failed: number;
    /** People the email was not for, who passed it by. */
    skipped: number;
    opened: number;
    clicked: number;
    /** The recipient's mail server turned it away for good. */
    bounced: number;
    /** Reported as spam. */
    complained: number;
};

/** One email of a sequence. */
export type SequenceStep = {
    id: string;
    /** How long after the email before it, or after joining for the first. */
    delay_minutes: number;
    subject: string;
    body: string;
    /** Who of the people reaching it are sent it; null for everyone. */
    condition: StepCondition | null;
    /** The earlier email a condition about opening or links is about. */
    condition_step_id: string | null;
    /** The email score a condition about the score is about. */
    condition_score: number | null;
    stats: StepStats;
    /** Whether it has come to anyone; then it can no longer be taken out. */
    has_gone: boolean;
};

export type StepCondition =
    | 'opened'
    | 'not_opened'
    | 'clicked'
    | 'not_clicked'
    | 'score_at_least'
    | 'score_below';

/**
 * The conditions an email can have, as the start of a sentence the
 * earlier email or the score ends: "People who opened" … "email 1".
 */
export const STEP_CONDITIONS: {
    value: StepCondition;
    label: string;
    about: 'step' | 'score';
}[] = [
    { value: 'opened', label: 'People who opened', about: 'step' },
    { value: 'not_opened', label: 'People who did not open', about: 'step' },
    {
        value: 'clicked',
        label: 'People who followed a link in',
        about: 'step',
    },
    {
        value: 'not_clicked',
        label: 'People who followed no link in',
        about: 'step',
    },
    {
        value: 'score_at_least',
        label: 'People with an email score of at least',
        about: 'score',
    },
    {
        value: 'score_below',
        label: 'People with an email score below',
        about: 'score',
    },
];

/**
 * Who an email is for, in words: "People who did not open email 1". Null
 * when it is for everyone who reaches it.
 */
export function describeCondition(
    step: SequenceStep,
    steps: SequenceStep[],
): string | null {
    const condition = STEP_CONDITIONS.find(
        (item) => item.value === step.condition,
    );

    if (!condition) {
        return null;
    }

    if (condition.about === 'score') {
        return `${condition.label} ${step.condition_score ?? 0}`;
    }

    const earlier = steps.findIndex(
        (item) => item.id === step.condition_step_id,
    );

    return `${condition.label} ${earlier === -1 ? 'an email no longer here' : `email ${earlier + 1}`}`;
}

const TONES = {
    draft: 'neutral',
    active: 'success',
    paused: 'warning',
} as const;

export function SequenceStatusBadge({
    status,
    label,
}: {
    status: SequenceStatus;
    label: string;
}) {
    return <SoftBadge tone={TONES[status]}>{label}</SoftBadge>;
}

export type WaitUnit = 'minutes' | 'hours' | 'days';

export const WAIT_UNITS: Record<WaitUnit, number> = {
    minutes: 1,
    hours: 60,
    days: 1440,
};

/** A wait in the largest unit that holds it exactly: 2880 minutes is 2 days. */
export function splitWait(minutes: number): { amount: number; unit: WaitUnit } {
    if (minutes > 0 && minutes % WAIT_UNITS.days === 0) {
        return { amount: minutes / WAIT_UNITS.days, unit: 'days' };
    }

    if (minutes > 0 && minutes % WAIT_UNITS.hours === 0) {
        return { amount: minutes / WAIT_UNITS.hours, unit: 'hours' };
    }

    return minutes === 0
        ? { amount: 0, unit: 'days' }
        : { amount: minutes, unit: 'minutes' };
}

/** When a step is sent, in words: "2 days after the email before". */
export function describeWait(minutes: number, isFirst: boolean): string {
    if (minutes === 0) {
        return isFirst
            ? 'As soon as they join'
            : 'Straight after the email before';
    }

    const { amount, unit } = splitWait(minutes);
    const length = `${amount} ${amount === 1 ? unit.slice(0, -1) : unit}`;

    return `${length} after ${isFirst ? 'they join' : 'the email before'}`;
}
