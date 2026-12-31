import { Link, router, usePoll } from '@inertiajs/react';
import { useEffect } from 'react';
import {
    formatDateTime,
    shareOfSent,
} from '@/components/broadcasts/broadcast-meta';
import type { BroadcastStats } from '@/components/broadcasts/broadcast-meta';
import DataTable, { dataTableColumns } from '@/components/data-table';
import Pager from '@/components/pager';
import SoftBadge from '@/components/soft-badge';
import { cn } from '@/lib/utils';
import { show } from '@/routes/broadcasts';
import { index as contactsIndex } from '@/routes/contacts';
import { show as showLead } from '@/routes/leads';
import type { Paginated } from '@/types';

type RecipientStatus = 'pending' | 'sending' | 'sent' | 'failed' | 'skipped';

type Feedback = 'bounced' | 'complained';

/** What recipients can be narrowed to. */
type RecipientFilter = RecipientStatus | Feedback;

/** Someone a broadcast went to, or was to go to. */
export type BroadcastRecipient = {
    id: string;
    email: string;
    /** Their name when sending began; empty when they had none. */
    name: string;
    company: string | null;
    /** The lead or contact they were picked as. */
    record_type: 'lead' | 'contact' | null;
    record_id: string | null;
    status: RecipientStatus;
    status_label: string;
    /** What came back about the email after it was sent. */
    feedback: { value: Feedback; label: string; explanation: string } | null;
    /** Why it was not sent to them. */
    error: string | null;
    sent_at: string | null;
    opened_at: string | null;
    opens: number;
    clicked_at: string | null;
    clicks: number;
};

const TONES = {
    pending: 'neutral',
    sending: 'neutral',
    sent: 'success',
    failed: 'destructive',
    skipped: 'warning',
} as const;

const column = dataTableColumns<BroadcastRecipient>();

const columns = column.columns([
    column.accessor('email', {
        header: 'To',
        cell: (info) => {
            const { name, company, record_type, record_id } = info.row.original;
            const href =
                record_id === null
                    ? null
                    : record_type === 'lead'
                      ? showLead.url(record_id)
                      : contactsIndex.url({ query: { contact: record_id } });

            return (
                <div className="min-w-0">
                    {href ? (
                        <Link
                            href={href}
                            className="font-medium hover:underline"
                        >
                            {name || info.getValue()}
                        </Link>
                    ) : (
                        <span className="font-medium">
                            {name || info.getValue()}
                        </span>
                    )}
                    <div className="truncate text-xs text-muted-foreground">
                        {[name ? info.getValue() : null, company]
                            .filter(Boolean)
                            .join(' · ')}
                    </div>
                </div>
            );
        },
    }),
    column.accessor('status', {
        header: 'Email',
        cell: (info) => {
            const { feedback, status_label, error } = info.row.original;
            const note = feedback?.explanation ?? error;

            return (
                <div>
                    <SoftBadge
                        tone={feedback ? 'destructive' : TONES[info.getValue()]}
                    >
                        {feedback?.label ?? status_label}
                    </SoftBadge>
                    {note && (
                        <div className="mt-1 text-xs text-muted-foreground">
                            {note}
                        </div>
                    )}
                </div>
            );
        },
    }),
    column.accessor('sent_at', {
        header: 'Sent',
        meta: { className: 'whitespace-nowrap' },
        cell: (info) => (
            <span className="text-muted-foreground">
                {formatDateTime(info.getValue()) || '—'}
            </span>
        ),
    }),
    column.accessor('opened_at', {
        header: 'Opened',
        meta: { className: 'whitespace-nowrap' },
        cell: (info) => (
            <span className="text-muted-foreground">
                {formatDateTime(info.getValue()) || '—'}
            </span>
        ),
    }),
    column.accessor('clicked_at', {
        header: 'Clicked',
        meta: { className: 'whitespace-nowrap' },
        cell: (info) => (
            <span className="text-muted-foreground">
                {formatDateTime(info.getValue()) || '—'}
            </span>
        ),
    }),
]);

const FILTERS: { value: RecipientFilter | null; label: string }[] = [
    { value: null, label: 'Everyone' },
    { value: 'sent', label: 'Sent' },
    { value: 'failed', label: 'Not sent' },
    { value: 'skipped', label: 'Skipped' },
    { value: 'pending', label: 'Waiting' },
];

const FEEDBACK_FILTERS: typeof FILTERS = [
    { value: 'bounced', label: 'Bounced' },
    { value: 'complained', label: 'Reported as spam' },
];

/** How long after the last email bounces are still looked out for. */
const SETTLING_MS = 10 * 60 * 1000;

function Figure({
    label,
    value,
    detail,
}: {
    label: string;
    value: string | number;
    detail?: string;
}) {
    return (
        <div className="rounded-lg border bg-card px-3.5 py-3">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="mt-0.5 text-xl font-semibold tabular-nums">
                {value}
            </div>
            {detail && (
                <div className="text-xs text-muted-foreground">{detail}</div>
            )}
        </div>
    );
}

/**
 * How a broadcast went: how many it went to, how many opened it or
 * followed a link, how many bounced or were reported as spam, and the
 * people themselves, a page at a time. While it is going out, and for a
 * few minutes after, as bounces come back later, the figures keep
 * themselves up to date.
 *
 * An opening is known by a picture in the email being loaded. Some mail
 * programs load pictures themselves and others never do, so it is a guide,
 * not a count.
 */
export default function BroadcastResults({
    broadcastId,
    stats,
    recipients,
    recipientStatus,
    isGoingOut,
    finishedAt,
    reportsFeedback,
}: {
    broadcastId: string;
    stats: BroadcastStats;
    recipients: Paginated<BroadcastRecipient>;
    /** What the recipients are narrowed to. */
    recipientStatus: RecipientFilter | null;
    isGoingOut: boolean;
    finishedAt: string | null;
    /** Whether bounces and spam reports are heard of on this installation. */
    reportsFeedback: boolean;
}) {
    const { start, stop } = usePoll(
        5000,
        { only: ['broadcast', 'recipients'] },
        { autoStart: false },
    );

    useEffect(() => {
        const settlingFor =
            reportsFeedback && finishedAt
                ? Date.parse(finishedAt) + SETTLING_MS - Date.now()
                : 0;

        if (!isGoingOut && settlingFor <= 0) {
            return;
        }

        start();

        const timer = isGoingOut ? undefined : setTimeout(stop, settlingFor);

        return () => {
            clearTimeout(timer);
            stop();
        };
    }, [isGoingOut, finishedAt, reportsFeedback, start, stop]);

    const waiting =
        stats.recipients - stats.sent - stats.failed - stats.skipped;
    // Kept in sight for a broadcast that has some, even once reporting is off.
    const showsFeedback =
        reportsFeedback || stats.bounced > 0 || stats.complained > 0;
    const filters = showsFeedback ? [...FILTERS, ...FEEDBACK_FILTERS] : FILTERS;

    return (
        <div className="space-y-4">
            <div
                className={cn(
                    'grid grid-cols-2 gap-3',
                    showsFeedback
                        ? 'sm:grid-cols-4 lg:grid-cols-7'
                        : 'sm:grid-cols-3 lg:grid-cols-5',
                )}
            >
                <Figure label="Recipients" value={stats.recipients} />
                <Figure
                    label="Sent"
                    value={stats.sent}
                    detail={
                        isGoingOut && waiting > 0
                            ? `${waiting} waiting`
                            : undefined
                    }
                />
                <Figure
                    label="Not sent"
                    value={stats.failed + stats.skipped}
                    detail={
                        stats.skipped > 0
                            ? `${stats.skipped} skipped`
                            : undefined
                    }
                />
                <Figure
                    label="Opened"
                    value={shareOfSent(stats.opened, stats.sent)}
                />
                <Figure
                    label="Clicked"
                    value={shareOfSent(stats.clicked, stats.sent)}
                />
                {showsFeedback && (
                    <>
                        <Figure
                            label="Bounced"
                            value={shareOfSent(stats.bounced, stats.sent)}
                        />
                        <Figure
                            label="Reported as spam"
                            value={shareOfSent(stats.complained, stats.sent)}
                        />
                    </>
                )}
            </div>

            <div
                role="group"
                aria-label="Narrow recipients"
                className="flex w-fit max-w-full flex-wrap gap-0.5 rounded-md bg-muted p-0.5"
            >
                {filters.map((filter) => (
                    <button
                        key={filter.value ?? 'all'}
                        type="button"
                        aria-pressed={recipientStatus === filter.value}
                        onClick={() =>
                            router.visit(
                                show.url(broadcastId, {
                                    query: { status: filter.value },
                                }),
                                {
                                    only: ['recipients', 'recipientStatus'],
                                    preserveScroll: true,
                                    preserveState: true,
                                },
                            )
                        }
                        className={cn(
                            'rounded-[5px] px-2.5 py-1 text-xs',
                            recipientStatus === filter.value
                                ? 'bg-card font-medium text-foreground shadow-xs'
                                : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {filter.label}
                    </button>
                ))}
            </div>

            {recipients.data.length === 0 ? (
                <p className="rounded-lg border bg-card px-3.5 py-6 text-center text-sm text-muted-foreground">
                    {recipientStatus
                        ? 'Nobody here.'
                        : 'Nobody in the segment could be emailed when sending began.'}
                </p>
            ) : (
                <DataTable
                    columns={columns}
                    data={recipients.data}
                    getRowId={(recipient) => recipient.id}
                />
            )}
            <Pager page={recipients} only="recipients" />

            <p className="text-xs text-muted-foreground">
                Opened is a guide: it is known from a picture in the email being
                loaded, which some mail programs do by themselves and others
                never do.
            </p>
        </div>
    );
}
