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
        cell: (info) => (
            <div>
                <SoftBadge tone={TONES[info.getValue()]}>
                    {info.row.original.status_label}
                </SoftBadge>
                {info.row.original.error && (
                    <div className="mt-1 text-xs text-muted-foreground">
                        {info.row.original.error}
                    </div>
                )}
            </div>
        ),
    }),
    column.accessor('sent_at', {
        header: 'Sent',
        cell: (info) => (
            <span className="text-muted-foreground">
                {formatDateTime(info.getValue()) || '—'}
            </span>
        ),
    }),
    column.accessor('opened_at', {
        header: 'Opened',
        cell: (info) => (
            <span className="text-muted-foreground">
                {formatDateTime(info.getValue()) || '—'}
            </span>
        ),
    }),
    column.accessor('clicked_at', {
        header: 'Clicked',
        cell: (info) => (
            <span className="text-muted-foreground">
                {formatDateTime(info.getValue()) || '—'}
            </span>
        ),
    }),
]);

const FILTERS: { value: RecipientStatus | null; label: string }[] = [
    { value: null, label: 'Everyone' },
    { value: 'sent', label: 'Sent' },
    { value: 'failed', label: 'Not sent' },
    { value: 'skipped', label: 'Skipped' },
    { value: 'pending', label: 'Waiting' },
];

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
 * followed a link, and the people themselves, a page at a time. While it
 * is going out the figures keep themselves up to date.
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
}: {
    broadcastId: string;
    stats: BroadcastStats;
    recipients: Paginated<BroadcastRecipient>;
    /** The status the recipients are narrowed to. */
    recipientStatus: RecipientStatus | null;
    isGoingOut: boolean;
}) {
    const { start, stop } = usePoll(
        5000,
        { only: ['broadcast', 'recipients'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (!isGoingOut) {
            return;
        }

        start();

        return stop;
    }, [isGoingOut, start, stop]);

    const waiting =
        stats.recipients - stats.sent - stats.failed - stats.skipped;

    return (
        <div className="space-y-4">
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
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
            </div>

            <div
                role="group"
                aria-label="Narrow recipients"
                className="flex w-fit gap-0.5 rounded-md bg-muted p-0.5"
            >
                {FILTERS.map((filter) => (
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
