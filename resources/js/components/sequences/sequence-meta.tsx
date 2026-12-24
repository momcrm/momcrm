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
    opened: number;
    clicked: number;
};

/** One email of a sequence. */
export type SequenceStep = {
    id: string;
    /** How long after the email before it, or after joining for the first. */
    delay_minutes: number;
    subject: string;
    body: string;
    stats: StepStats;
    /** Whether anyone has been sent it; then it can no longer be taken out. */
    has_gone: boolean;
};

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
