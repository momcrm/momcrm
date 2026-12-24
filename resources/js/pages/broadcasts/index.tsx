import { Head, Link, router } from '@inertiajs/react';
import { Copy, MoreHorizontal, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { MouseEvent } from 'react';
import DeleteEmailBroadcastController from '@/actions/App/EmailBroadcast/Controllers/DeleteEmailBroadcastController';
import {
    BroadcastStatusBadge,
    broadcastTitle,
    formatDateTime,
    shareOfSent,
} from '@/components/broadcasts/broadcast-meta';
import type { BroadcastSummary } from '@/components/broadcasts/broadcast-meta';
import ConfirmDelete from '@/components/confirm-delete';
import DataTable, { dataTableColumns } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { timeAgo } from '@/lib/format';
import { index, show, store } from '@/routes/broadcasts';

type Broadcast = BroadcastSummary & { created_by_name: string | null };

const column = dataTableColumns<Broadcast>();

/**
 * Keeps a click on a control inside a row from also opening the broadcast.
 */
function stopRowClick(event: MouseEvent): void {
    event.stopPropagation();
}

/** Starts a draft, as a copy of an earlier broadcast when one is given. */
function startDraft(copy?: string): void {
    router.post(store.url(), copy ? { copy } : {});
}

/** When it goes, went or was last touched. */
function when(broadcast: Broadcast): string {
    if (broadcast.status === 'scheduled') {
        return `Goes ${formatDateTime(broadcast.scheduled_at)}`;
    }

    if (broadcast.finished_at) {
        return formatDateTime(broadcast.finished_at);
    }

    return `Changed ${timeAgo(broadcast.updated_at)}`;
}

function broadcastColumns({
    canManage,
    onDelete,
}: {
    canManage: boolean;
    onDelete: (broadcast: Broadcast) => void;
}) {
    return column.columns([
        column.accessor('subject', {
            header: 'Broadcast',
            cell: (info) => (
                <Link
                    href={show(info.row.original.id)}
                    onClick={stopRowClick}
                    className="font-medium hover:underline"
                >
                    {broadcastTitle(info.getValue())}
                </Link>
            ),
        }),
        column.accessor('status', {
            header: 'Status',
            cell: (info) => (
                <BroadcastStatusBadge
                    status={info.getValue()}
                    label={info.row.original.status_label}
                />
            ),
        }),
        column.accessor('segment_name', {
            header: 'To',
            cell: (info) => (
                <span className="text-muted-foreground">
                    {info.getValue() ?? '—'}
                </span>
            ),
        }),
        column.accessor((row) => row.stats.sent, {
            id: 'sent',
            header: 'Sent',
            meta: { className: 'text-right tabular-nums' },
            cell: (info) =>
                info.row.original.stats.recipients > 0 ? info.getValue() : '—',
        }),
        column.accessor((row) => row.stats.opened, {
            id: 'opened',
            header: 'Opened',
            meta: { className: 'text-right tabular-nums' },
            cell: (info) =>
                shareOfSent(info.getValue(), info.row.original.stats.sent),
        }),
        column.accessor((row) => row.stats.clicked, {
            id: 'clicked',
            header: 'Clicked',
            meta: { className: 'text-right tabular-nums' },
            cell: (info) =>
                shareOfSent(info.getValue(), info.row.original.stats.sent),
        }),
        column.display({
            id: 'when',
            header: 'When',
            cell: (info) => (
                <span className="text-muted-foreground">
                    {when(info.row.original)}
                </span>
            ),
        }),
        ...(canManage
            ? [
                  column.display({
                      id: 'actions',
                      meta: { className: 'w-10' },
                      cell: (info) => (
                          <DropdownMenu>
                              <DropdownMenuTrigger asChild>
                                  <Button
                                      variant="ghost"
                                      size="icon-sm"
                                      aria-label={`Actions for ${broadcastTitle(info.row.original.subject)}`}
                                      onClick={stopRowClick}
                                  >
                                      <MoreHorizontal className="size-4" />
                                  </Button>
                              </DropdownMenuTrigger>
                              <DropdownMenuContent
                                  align="end"
                                  onClick={stopRowClick}
                              >
                                  <DropdownMenuItem
                                      onSelect={() =>
                                          startDraft(info.row.original.id)
                                      }
                                  >
                                      <Copy />
                                      Use again
                                  </DropdownMenuItem>
                                  <DropdownMenuItem
                                      variant="destructive"
                                      disabled={
                                          info.row.original.status === 'sending'
                                      }
                                      onSelect={() =>
                                          onDelete(info.row.original)
                                      }
                                  >
                                      <Trash2 />
                                      Delete
                                  </DropdownMenuItem>
                              </DropdownMenuContent>
                          </DropdownMenu>
                      ),
                  }),
              ]
            : []),
    ]);
}

/**
 * The team's broadcasts: marketing emails sent once to a segment, the
 * newest first, with where each is and how it went.
 */
export default function BroadcastsIndex({
    broadcasts,
    enabled,
    can,
}: {
    broadcasts: Broadcast[];
    /** Whether this installation sends broadcasts at all. */
    enabled: boolean;
    can: { manage: boolean };
}) {
    const [deleting, setDeleting] = useState<Broadcast | null>(null);
    const canStart = can.manage && enabled;
    const columns = broadcastColumns({
        canManage: can.manage,
        onDelete: setDeleting,
    });

    return (
        <>
            <Head title="Broadcasts" />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Broadcasts"
                    description="Marketing emails sent once to a segment. Only people who have not unsubscribed get them."
                    actions={
                        canStart && (
                            <Button onClick={() => startDraft()}>
                                <Plus />
                                New broadcast
                            </Button>
                        )
                    }
                />

                {!enabled && (
                    <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                        Broadcasts are turned off on this installation, so
                        nothing can be sent.
                    </p>
                )}

                {broadcasts.length === 0 ? (
                    <EmptyState
                        title="No broadcasts yet"
                        description={
                            can.manage
                                ? 'Write an email, pick the segment it goes to, then send it now or schedule it.'
                                : 'Your team has not sent any yet. Owners and admins write and send them.'
                        }
                        action={
                            canStart && (
                                <Button onClick={() => startDraft()}>
                                    New broadcast
                                </Button>
                            )
                        }
                    />
                ) : (
                    <DataTable
                        columns={columns}
                        data={broadcasts}
                        getRowId={(broadcast) => broadcast.id}
                        onRowClick={(broadcast) =>
                            router.visit(show(broadcast.id))
                        }
                    />
                )}
            </div>

            {deleting && (
                <ConfirmDelete
                    action={DeleteEmailBroadcastController.form(deleting.id)}
                    title={`Delete ${broadcastTitle(deleting.subject)}?`}
                    description="The broadcast is deleted with the record of who it went to and who opened it. Emails already sent stay sent."
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    onSuccess={() => setDeleting(null)}
                />
            )}
        </>
    );
}

BroadcastsIndex.layout = {
    breadcrumbs: [{ title: 'Broadcasts', href: index() }],
};
