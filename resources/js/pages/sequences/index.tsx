import { Head, Link, router } from '@inertiajs/react';
import { MoreHorizontal, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { MouseEvent } from 'react';
import DeleteEmailSequenceController from '@/actions/App/EmailSequence/Controllers/DeleteEmailSequenceController';
import ConfirmDelete from '@/components/confirm-delete';
import DataTable, { dataTableColumns } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import { SequenceStatusBadge } from '@/components/sequences/sequence-meta';
import type { SequenceSummary } from '@/components/sequences/sequence-meta';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { index, show, store } from '@/routes/sequences';

type Sequence = SequenceSummary & {
    /** How many emails it has. */
    steps: number;
};

const column = dataTableColumns<Sequence>();

/**
 * Keeps a click on a control inside a row from also opening the sequence.
 */
function stopRowClick(event: MouseEvent): void {
    event.stopPropagation();
}

function startSequence(): void {
    router.post(store.url());
}

function sequenceColumns({
    canManage,
    onDelete,
}: {
    canManage: boolean;
    onDelete: (sequence: Sequence) => void;
}) {
    return column.columns([
        column.accessor('name', {
            header: 'Sequence',
            cell: (info) => (
                <Link
                    href={show(info.row.original.id)}
                    onClick={stopRowClick}
                    className="font-medium hover:underline"
                >
                    {info.getValue()}
                </Link>
            ),
        }),
        column.accessor('status', {
            header: 'Status',
            cell: (info) => (
                <SequenceStatusBadge
                    status={info.getValue()}
                    label={info.row.original.status_label}
                />
            ),
        }),
        column.accessor('segment_name', {
            header: 'For',
            cell: (info) => (
                <span className="text-muted-foreground">
                    {info.getValue() ?? '—'}
                </span>
            ),
        }),
        column.accessor('steps', {
            header: 'Emails',
            meta: { className: 'text-right tabular-nums' },
        }),
        column.accessor((row) => row.people.active, {
            id: 'active',
            header: 'Going',
            meta: { className: 'text-right tabular-nums' },
        }),
        column.accessor((row) => row.people.finished, {
            id: 'finished',
            header: 'Finished',
            meta: { className: 'text-right tabular-nums' },
        }),
        column.accessor((row) => row.people.stopped, {
            id: 'stopped',
            header: 'Stopped',
            meta: { className: 'text-right tabular-nums' },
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
                                      aria-label={`Actions for ${info.row.original.name}`}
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
                                      variant="destructive"
                                      disabled={
                                          info.row.original.status === 'active'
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
 * The team's sequences: series of marketing emails each person in a
 * segment gets one after another, with how their people are getting on.
 */
export default function SequencesIndex({
    sequences,
    enabled,
    can,
}: {
    sequences: Sequence[];
    /** Whether this installation sends marketing emails at all. */
    enabled: boolean;
    can: { manage: boolean };
}) {
    const [deleting, setDeleting] = useState<Sequence | null>(null);
    const canStart = can.manage && enabled;
    const columns = sequenceColumns({
        canManage: can.manage,
        onDelete: setDeleting,
    });

    return (
        <>
            <Head title="Sequences" />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Sequences"
                    description="A series of marketing emails each person in a segment gets one after another. People start when they come into the segment and stop if they leave it or unsubscribe."
                    actions={
                        canStart && (
                            <Button onClick={startSequence}>
                                <Plus />
                                New sequence
                            </Button>
                        )
                    }
                />

                {!enabled && (
                    <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                        Marketing emails are turned off on this installation, so
                        nothing is sent.
                    </p>
                )}

                {sequences.length === 0 ? (
                    <EmptyState
                        title="No sequences yet"
                        description={
                            can.manage
                                ? 'Write the emails, say how long to wait between them, pick a segment and turn it on.'
                                : 'Your team has none yet. Owners and admins write them and turn them on.'
                        }
                        action={
                            canStart && (
                                <Button onClick={startSequence}>
                                    New sequence
                                </Button>
                            )
                        }
                    />
                ) : (
                    <DataTable
                        columns={columns}
                        data={sequences}
                        getRowId={(sequence) => sequence.id}
                        onRowClick={(sequence) =>
                            router.visit(show(sequence.id))
                        }
                    />
                )}
            </div>

            {deleting && (
                <ConfirmDelete
                    action={DeleteEmailSequenceController.form(deleting.id)}
                    title={`Delete ${deleting.name}?`}
                    description="The sequence is deleted with its emails and the record of who went through it. Emails already sent stay sent."
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    onSuccess={() => setDeleting(null)}
                />
            )}
        </>
    );
}

SequencesIndex.layout = {
    breadcrumbs: [{ title: 'Sequences', href: index() }],
};
