import SoftBadge from '@/components/soft-badge';

export type BroadcastStatus =
    | 'draft'
    | 'scheduled'
    | 'sending'
    | 'sent'
    | 'cancelled';

/** How a broadcast has gone, counted over its recipients. */
export type BroadcastStats = {
    recipients: number;
    sent: number;
    /** The mail server did not take it, or sending was cut short. */
    failed: number;
    /** Not tried: they unsubscribed first, or the broadcast was cancelled. */
    skipped: number;
    opened: number;
    clicked: number;
    /** The recipient's mail server turned it away for good. */
    bounced: number;
    /** Reported as spam. */
    complained: number;
};

/** A broadcast as the list shows it. */
export type BroadcastSummary = {
    id: string;
    subject: string;
    status: BroadcastStatus;
    status_label: string;
    /** Null until a segment is picked. */
    segment_name: string | null;
    scheduled_at: string | null;
    finished_at: string | null;
    updated_at: string | null;
    stats: BroadcastStats;
};

const TONES = {
    draft: 'neutral',
    scheduled: 'info',
    sending: 'primary',
    sent: 'success',
    cancelled: 'warning',
} as const;

export function BroadcastStatusBadge({
    status,
    label,
}: {
    status: BroadcastStatus;
    label: string;
}) {
    return <SoftBadge tone={TONES[status]}>{label}</SoftBadge>;
}

const dateTime = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/** A moment as the reader's own clock has it, such as "24 Dec 2026, 9:00 am". */
export function formatDateTime(iso: string | null): string {
    return iso ? dateTime.format(new Date(iso)) : '';
}

/** How many of those the email went to did something, as "12 · 40%". */
export function shareOfSent(count: number, sent: number): string {
    return sent > 0 ? `${count} · ${Math.round((count / sent) * 100)}%` : '—';
}

/** What to call a broadcast that has no subject yet. */
export function broadcastTitle(subject: string): string {
    return subject.trim() === '' ? 'Untitled broadcast' : subject;
}
