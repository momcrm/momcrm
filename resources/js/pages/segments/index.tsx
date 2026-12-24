import { Form, Head, Link, router } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Save, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { MouseEvent } from 'react';
import ConfirmDelete from '@/components/confirm-delete';
import DataTable, { dataTableColumns } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import SoftBadge from '@/components/soft-badge';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { timeAgo } from '@/lib/format';
import DeleteSegmentController from '@/actions/App/Segment/Controllers/DeleteSegmentController';
import UpdateSegmentController from '@/actions/App/Segment/Controllers/UpdateSegmentController';
import { index as contactsIndex } from '@/routes/contacts';
import { index as leadsIndex } from '@/routes/leads';
import { index, show } from '@/routes/segments';

type Segment = {
    id: string;
    name: string;
    target: 'lead' | 'contact';
    target_label: string;
    /** How many records it matches now. */
    people: number;
    /** At how many different addresses they can be sent marketing emails. */
    emailable: number;
    created_by_name: string | null;
    updated_at: string | null;
};

const column = dataTableColumns<Segment>();

/**
 * Keeps a click on a control inside a row from also opening the segment.
 */
function stopRowClick(event: MouseEvent): void {
    event.stopPropagation();
}

function segmentColumns({
    onRename,
    onDelete,
}: {
    onRename: (segment: Segment) => void;
    onDelete: (segment: Segment) => void;
}) {
    return column.columns([
        column.accessor('name', {
            header: 'Segment',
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
        column.accessor('target_label', {
            header: 'Of',
            cell: (info) => (
                <SoftBadge tone="neutral">{info.getValue()}</SoftBadge>
            ),
        }),
        column.accessor('people', {
            header: 'People',
            meta: { className: 'text-right tabular-nums' },
        }),
        column.accessor('emailable', {
            header: 'Can be emailed',
            meta: { className: 'text-right tabular-nums' },
        }),
        column.accessor('created_by_name', {
            header: 'Saved by',
            cell: (info) => (
                <span className="text-muted-foreground">
                    {info.getValue() ?? '—'}
                </span>
            ),
        }),
        column.accessor('updated_at', {
            header: 'Changed',
            cell: (info) => (
                <span className="text-muted-foreground">
                    {timeAgo(info.getValue())}
                </span>
            ),
        }),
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
                    <DropdownMenuContent align="end" onClick={stopRowClick}>
                        <DropdownMenuItem
                            onSelect={() => onRename(info.row.original)}
                        >
                            <Pencil />
                            Rename
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            variant="destructive"
                            onSelect={() => onDelete(info.row.original)}
                        >
                            <Trash2 />
                            Delete
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            ),
        }),
    ]);
}

/**
 * Gives a segment another name. Its filters are changed from its list.
 */
function RenameSegmentDialog({
    segment,
    onClose,
}: {
    segment: Segment | null;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={segment !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-md">
                <DialogTitle>Rename segment</DialogTitle>
                <DialogDescription>
                    To change who is in it, open the segment, change the filters
                    and pick Options, then Update segment.
                </DialogDescription>
                {segment && (
                    <Form
                        key={segment.id}
                        {...UpdateSegmentController.form(segment.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <DialogBody>
                                    <FormField
                                        id="segment-name"
                                        label="Name"
                                        error={errors.name}
                                    >
                                        <Input
                                            id="segment-name"
                                            name="name"
                                            defaultValue={segment.name}
                                            maxLength={100}
                                            autoFocus
                                            required
                                        />
                                    </FormField>
                                </DialogBody>

                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        onClick={onClose}
                                    >
                                        Cancel
                                    </Button>
                                    <SubmitButton
                                        icon={Save}
                                        processing={processing}
                                        data-test="rename-segment-button"
                                    >
                                        Save
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}

/**
 * The team's segments: saved audiences of leads or contacts, each with how
 * many people it matches now and how many of them can be sent marketing
 * emails. Opening one shows its list with its filters on.
 */
export default function SegmentsIndex({ segments }: { segments: Segment[] }) {
    const [renaming, setRenaming] = useState<Segment | null>(null);
    const [deleting, setDeleting] = useState<Segment | null>(null);
    const columns = segmentColumns({
        onRename: setRenaming,
        onDelete: setDeleting,
    });

    return (
        <>
            <Head title="Segments" />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Segments"
                    description="Audiences saved from the filters of your leads and contacts. Each shows whoever matches at the time."
                />

                {segments.length === 0 ? (
                    <EmptyState
                        title="No segments yet"
                        description="Filter your leads or contacts down to the people you want, then pick Options and Save as segment."
                        action={
                            <span className="flex gap-2">
                                <Button asChild>
                                    <Link href={leadsIndex()}>Go to leads</Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={contactsIndex()}>
                                        Go to contacts
                                    </Link>
                                </Button>
                            </span>
                        }
                    />
                ) : (
                    <DataTable
                        columns={columns}
                        data={segments}
                        getRowId={(segment) => segment.id}
                        onRowClick={(segment) => router.visit(show(segment.id))}
                    />
                )}
            </div>

            <RenameSegmentDialog
                segment={renaming}
                onClose={() => setRenaming(null)}
            />

            {deleting && (
                <ConfirmDelete
                    action={DeleteSegmentController.form(deleting.id)}
                    title={`Delete ${deleting.name}?`}
                    description="The segment is deleted. The people it matched are not touched."
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    onSuccess={() => setDeleting(null)}
                />
            )}
        </>
    );
}

SegmentsIndex.layout = {
    breadcrumbs: [{ title: 'Segments', href: index() }],
};
