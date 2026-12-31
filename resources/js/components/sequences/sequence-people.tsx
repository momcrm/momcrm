import { Link, router } from '@inertiajs/react';
import { UserMinus } from 'lucide-react';
import { useState } from 'react';
import RemoveEmailSequenceMemberController from '@/actions/App/EmailSequenceMember/Controllers/RemoveEmailSequenceMemberController';
import { formatDateTime } from '@/components/broadcasts/broadcast-meta';
import ConfirmDelete from '@/components/confirm-delete';
import DataTable, { dataTableColumns } from '@/components/data-table';
import Pager from '@/components/pager';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { index as contactsIndex } from '@/routes/contacts';
import { show as showLead } from '@/routes/leads';
import { show } from '@/routes/sequences';
import type { Paginated } from '@/types';

type MemberStatus = 'active' | 'finished' | 'stopped';

type Feedback = 'bounced' | 'complained';

/** What people can be narrowed to. */
type MemberFilter = MemberStatus | Feedback;

/** Someone going through a sequence, or who has. */
export type SequenceMember = {
    id: string;
    email: string;
    /** Their name when they joined; empty when they had none. */
    name: string;
    company: string | null;
    /** The lead or contact they joined as. */
    record_type: 'lead' | 'contact' | null;
    record_id: string | null;
    status: MemberStatus;
    status_label: string;
    /** Why they were stopped before the end. */
    stop_reason: string | null;
    /** What came back about one of their emails, and which it was, from one. */
    feedback: {
        value: Feedback;
        label: string;
        explanation: string;
        email: number;
    } | null;
    /** How many of the sequence's emails they have been through: sent or passed by. */
    emails_had: number;
    /** When their next email is due; null once they are not going. */
    next_send_at: string | null;
    joined_at: string | null;
};

const TONES = {
    active: 'info',
    finished: 'success',
    stopped: 'warning',
} as const;

const FILTERS: { value: MemberFilter | null; label: string }[] = [
    { value: null, label: 'Everyone' },
    { value: 'active', label: 'Going' },
    { value: 'finished', label: 'Finished' },
    { value: 'stopped', label: 'Stopped' },
];

const FEEDBACK_FILTERS: typeof FILTERS = [
    { value: 'bounced', label: 'Bounced' },
    { value: 'complained', label: 'Reported as spam' },
];

const column = dataTableColumns<SequenceMember>();

function memberColumns({
    steps,
    canManage,
    onRemove,
}: {
    steps: number;
    canManage: boolean;
    onRemove: (member: SequenceMember) => void;
}) {
    return column.columns([
        column.accessor('email', {
            header: 'Person',
            cell: (info) => {
                const { name, company, record_type, record_id } =
                    info.row.original;
                const href =
                    record_id === null
                        ? null
                        : record_type === 'lead'
                          ? showLead.url(record_id)
                          : contactsIndex.url({
                                query: { contact: record_id },
                            });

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
            header: 'Status',
            cell: (info) => {
                const { status_label, stop_reason, feedback } =
                    info.row.original;

                return (
                    <div>
                        <div className="flex flex-wrap gap-1">
                            <SoftBadge tone={TONES[info.getValue()]}>
                                {status_label}
                            </SoftBadge>
                            {feedback && (
                                <SoftBadge tone="destructive">
                                    {feedback.label}
                                </SoftBadge>
                            )}
                        </div>
                        {stop_reason && (
                            <div className="mt-1 text-xs text-muted-foreground">
                                {stop_reason}
                            </div>
                        )}
                        {feedback && (
                            <div className="mt-1 text-xs text-muted-foreground">
                                Email {feedback.email}: {feedback.explanation}
                            </div>
                        )}
                    </div>
                );
            },
        }),
        column.accessor('emails_had', {
            header: 'Steps',
            meta: { className: 'whitespace-nowrap' },
            cell: (info) => (
                <span className="text-muted-foreground tabular-nums">
                    {Math.min(info.getValue(), steps)} of {steps}
                </span>
            ),
        }),
        column.accessor('next_send_at', {
            header: 'Next email',
            meta: { className: 'whitespace-nowrap' },
            cell: (info) => (
                <span className="text-muted-foreground">
                    {formatDateTime(info.getValue()) || '—'}
                </span>
            ),
        }),
        column.accessor('joined_at', {
            header: 'Joined',
            meta: { className: 'whitespace-nowrap' },
            cell: (info) => (
                <span className="text-muted-foreground">
                    {formatDateTime(info.getValue()) || '—'}
                </span>
            ),
        }),
        ...(canManage
            ? [
                  column.display({
                      id: 'actions',
                      meta: { className: 'w-10' },
                      cell: (info) =>
                          info.row.original.status === 'active' && (
                              <Button
                                  variant="ghost"
                                  size="icon-sm"
                                  aria-label={`Take ${info.row.original.name || info.row.original.email} out`}
                                  title="Take out of the sequence"
                                  onClick={() => onRemove(info.row.original)}
                              >
                                  <UserMinus className="size-4" />
                              </Button>
                          ),
                  }),
              ]
            : []),
    ]);
}

/**
 * The people going through a sequence, and those who have: how far each
 * has got and when their next email is due, a page at a time. Those who
 * may send marketing emails can take someone out.
 */
export default function SequencePeople({
    sequenceId,
    steps,
    members,
    memberStatus,
    showsFeedback,
    canManage,
}: {
    sequenceId: string;
    /** How many emails the sequence has. */
    steps: number;
    members: Paginated<SequenceMember>;
    /** What the people are narrowed to. */
    memberStatus: MemberFilter | null;
    /** Whether people can be narrowed to bounces and spam reports. */
    showsFeedback: boolean;
    canManage: boolean;
}) {
    const [removing, setRemoving] = useState<SequenceMember | null>(null);
    const columns = memberColumns({
        steps,
        canManage,
        onRemove: setRemoving,
    });

    return (
        <section className="space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-sm font-semibold">People</h2>
                <div
                    role="group"
                    aria-label="Narrow people"
                    className="flex w-fit max-w-full flex-wrap gap-0.5 rounded-md bg-muted p-0.5"
                >
                    {(showsFeedback
                        ? [...FILTERS, ...FEEDBACK_FILTERS]
                        : FILTERS
                    ).map((filter) => (
                        <button
                            key={filter.value ?? 'all'}
                            type="button"
                            aria-pressed={memberStatus === filter.value}
                            onClick={() =>
                                router.visit(
                                    show.url(sequenceId, {
                                        query: { status: filter.value },
                                    }),
                                    {
                                        only: ['members', 'memberStatus'],
                                        preserveScroll: true,
                                        preserveState: true,
                                    },
                                )
                            }
                            className={cn(
                                'rounded-[5px] px-2.5 py-1 text-xs',
                                memberStatus === filter.value
                                    ? 'bg-card font-medium text-foreground shadow-xs'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {filter.label}
                        </button>
                    ))}
                </div>
            </div>

            {members.data.length === 0 ? (
                <p className="rounded-lg border bg-card px-3.5 py-6 text-center text-sm text-muted-foreground">
                    {memberStatus
                        ? 'Nobody here.'
                        : 'Nobody has joined yet. People join from the segment once the sequence is on.'}
                </p>
            ) : (
                <DataTable
                    columns={columns}
                    data={members.data}
                    getRowId={(member) => member.id}
                />
            )}
            <Pager page={members} only="members" />

            {removing && (
                <ConfirmDelete
                    action={RemoveEmailSequenceMemberController.form({
                        sequence: sequenceId,
                        member: removing.id,
                    })}
                    title={`Take ${removing.name || removing.email} out?`}
                    description="They get no more of this sequence's emails and are not started on it again."
                    confirmLabel="Take out"
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setRemoving(null)}
                    onSuccess={() => setRemoving(null)}
                />
            )}
        </section>
    );
}
