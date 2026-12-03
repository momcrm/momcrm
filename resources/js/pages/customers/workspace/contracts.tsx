import { Head, router } from '@inertiajs/react';
import {
    FileText,
    MoreHorizontal,
    Paperclip,
    Plus,
    Settings,
    Trash2,
    X,
} from 'lucide-react';
import { useRef, useState } from 'react';
import type { FormEvent } from 'react';
import {
    ContractFields,
    useContractForm,
} from '@/components/contracts/contract-fields';
import ConfirmDelete from '@/components/confirm-delete';
import ContractSheet from '@/components/contracts/contract-sheet';
import type {
    ContractRow,
    ContractSheetTab,
} from '@/components/contracts/contract-sheet';
import {
    contractEndsSoon,
    contractStatusTones,
} from '@/components/contracts/contract-status';
import { TabHeader } from '@/components/customers/workspace-tab';
import DataTable, { dataTableColumns } from '@/components/data-table';
import type { DataTableSort } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import SoftBadge from '@/components/soft-badge';
import StatusPill from '@/components/status-pill';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { formatBytes } from '@/lib/format';
import { visitWithQuery } from '@/lib/query';
import { contracts as contractsTab } from '@/routes/customers';
import DeleteContractController from '@/actions/App/Contract/Controllers/DeleteContractController';
import { store } from '@/routes/contracts';
import type {
    Abilities,
    ContractStatus,
    CustomerWorkspace,
    Option,
} from '@/types';

type Filters = {
    status: ContractStatus | null;
    type: string | null;
    sort: string;
    direction: 'asc' | 'desc';
};

const RELOAD = [
    'contracts',
    'opened',
    'filters',
    'workspace',
    'customFieldLabels',
];

const dayFormatter = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

function formatDate(day: string | null): string {
    return day ? dayFormatter.format(new Date(`${day}T00:00:00`)) : '—';
}

type RowActions = {
    canManage: boolean;
    canDelete: boolean;
    onOpen: (contract: ContractRow, tab: ContractSheetTab) => void;
    onDelete: (contract: ContractRow) => void;
};

/**
 * A row's "⋯" menu: straight to the contract's documents or settings, or
 * delete it. Clicks stop here so they don't also open the row.
 */
function ContractRowMenu({
    contract,
    actions,
}: {
    contract: ContractRow;
    actions: RowActions;
}) {
    return (
        <div onClick={(event) => event.stopPropagation()}>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`Actions for ${contract.title}`}
                    >
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem
                        onSelect={() => actions.onOpen(contract, 'documents')}
                    >
                        <FileText />
                        Documents
                    </DropdownMenuItem>
                    {actions.canManage && (
                        <DropdownMenuItem
                            onSelect={() =>
                                actions.onOpen(contract, 'settings')
                            }
                        >
                            <Settings />
                            Settings
                        </DropdownMenuItem>
                    )}
                    {actions.canDelete && (
                        <>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                variant="destructive"
                                onSelect={() => actions.onDelete(contract)}
                            >
                                <Trash2 />
                                Delete…
                            </DropdownMenuItem>
                        </>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}

function buildColumns(statuses: Option[], actions: RowActions) {
    const column = dataTableColumns<ContractRow>();
    const statusLabel = (status: string) =>
        statuses.find((option) => option.value === status)?.label ?? status;

    return column.columns([
        column.accessor('title', {
            header: 'Title',
            enableSorting: true,
            cell: (info) => (
                <span className="flex min-w-0 items-center gap-2">
                    <span className="truncate font-medium">
                        {info.getValue()}
                    </span>
                    {info.row.original.documents.length > 0 && (
                        <span className="shrink-0 text-xs text-subtle-foreground">
                            {info.row.original.documents.length} doc
                            {info.row.original.documents.length === 1
                                ? ''
                                : 's'}
                        </span>
                    )}
                </span>
            ),
        }),
        column.accessor('type', {
            header: 'Type',
            meta: { className: 'w-20' },
            cell: (info) => (
                <span className="font-mono text-xs text-soft-foreground uppercase">
                    {info.getValue()}
                </span>
            ),
        }),
        column.accessor('status', {
            header: 'Status',
            meta: { className: 'w-44' },
            cell: (info) => (
                <span className="flex items-center gap-1.5">
                    <StatusPill tone={contractStatusTones[info.getValue()]}>
                        {statusLabel(info.getValue())}
                    </StatusPill>
                    {contractEndsSoon(info.row.original) && (
                        <SoftBadge tone="warning">Ends soon</SoftBadge>
                    )}
                </span>
            ),
        }),
        column.accessor('starts_on', {
            header: 'Starts',
            enableSorting: true,
            meta: { className: 'hidden md:table-cell w-28' },
            cell: (info) => (
                <span className="text-muted-foreground tabular-nums">
                    {formatDate(info.getValue())}
                </span>
            ),
        }),
        column.accessor('ends_on', {
            header: 'Ends',
            enableSorting: true,
            meta: { className: 'w-28' },
            cell: (info) => (
                <span className="text-muted-foreground tabular-nums">
                    {formatDate(info.getValue())}
                </span>
            ),
        }),
        column.display({
            id: 'actions',
            meta: { className: 'w-10 text-right' },
            cell: (info) => (
                <ContractRowMenu
                    contract={info.row.original}
                    actions={actions}
                />
            ),
        }),
    ]);
}

/**
 * Adds a contract to the company, with its signed copy and other documents
 * attached as it is saved, then hands over the new contract to open.
 */
function CreateContractDialog({
    customerId,
    types,
    statuses,
    documentCan,
    onCreated,
    onClose,
}: {
    customerId: string;
    types: Option[];
    statuses: Option[];
    documentCan: Abilities;
    onCreated: (contractId: string) => void;
    onClose: () => void;
}) {
    const form = useContractForm(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isSaving, setIsSaving] = useState(false);
    const [files, setFiles] = useState<File[]>([]);
    const fileInput = useRef<HTMLInputElement>(null);
    const fileError = Object.entries(errors).find(([key]) =>
        key.startsWith('files'),
    )?.[1];

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        router.post(
            store.url(customerId),
            { ...form.payload(), ...(files.length > 0 ? { files } : {}) },
            {
                forceFormData: files.length > 0,
                // Back on the tab, `open` names the new contract.
                only: [...RELOAD, 'open'],
                preserveScroll: true,
                onStart: () => setIsSaving(true),
                onFinish: () => setIsSaving(false),
                onError: setErrors,
                onSuccess: (page) => {
                    const id = page.props.open as string | null;

                    if (id) {
                        onCreated(id);
                    }

                    onClose();
                },
            },
        );
    };

    return (
        <Dialog open onOpenChange={(isOpen) => !isOpen && onClose()}>
            <DialogContent className="max-h-[88vh] sm:max-w-xl">
                <form onSubmit={onSubmit} className="space-y-4">
                    <DialogHeader>
                        <DialogTitle>New contract</DialogTitle>
                    </DialogHeader>

                    <DialogBody className="space-y-4">
                        <ContractFields
                            form={form}
                            types={types}
                            statuses={statuses}
                            errors={errors}
                            autoFocus
                        />

                        {documentCan.create && (
                            <section className="space-y-2">
                                <h3 className="text-sm font-medium">
                                    Documents
                                </h3>
                                {files.length > 0 && (
                                    <ul className="space-y-0.5">
                                        {files.map((file, index) => (
                                            <li
                                                key={`${index}-${file.name}`}
                                                className="flex h-8 items-center gap-2 rounded-md px-2 text-sm hover:bg-accent/60"
                                            >
                                                <Paperclip className="size-3.5 shrink-0 text-subtle-foreground" />
                                                <span className="min-w-0 flex-1 truncate">
                                                    {file.name}
                                                </span>
                                                <span className="text-xs text-subtle-foreground tabular-nums">
                                                    {formatBytes(file.size)}
                                                </span>
                                                <button
                                                    type="button"
                                                    aria-label={`Remove ${file.name}`}
                                                    onClick={() =>
                                                        setFiles(
                                                            files.filter(
                                                                (_, other) =>
                                                                    other !==
                                                                    index,
                                                            ),
                                                        )
                                                    }
                                                    className="text-subtle-foreground hover:text-foreground"
                                                >
                                                    <X className="size-3.5" />
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                                <button
                                    type="button"
                                    onClick={() => fileInput.current?.click()}
                                    onDragOver={(event) =>
                                        event.preventDefault()
                                    }
                                    onDrop={(event) => {
                                        event.preventDefault();
                                        setFiles([
                                            ...files,
                                            ...Array.from(
                                                event.dataTransfer.files,
                                            ),
                                        ]);
                                    }}
                                    className="flex h-10 w-full items-center justify-center gap-2 rounded-md border border-dashed text-sm text-muted-foreground hover:bg-accent/40 hover:text-foreground"
                                >
                                    <Paperclip className="size-4" />
                                    Attach the signed copy or other documents
                                </button>
                                <input
                                    ref={fileInput}
                                    type="file"
                                    multiple
                                    hidden
                                    onChange={(event) => {
                                        setFiles([
                                            ...files,
                                            ...Array.from(
                                                event.target.files ?? [],
                                            ),
                                        ]);
                                        event.target.value = '';
                                    }}
                                />
                                <InputError message={fileError} />
                            </section>
                        )}
                    </DialogBody>

                    <DialogFooter>
                        <Button type="button" variant="ghost" onClick={onClose}>
                            Cancel
                        </Button>
                        <SubmitButton icon={Plus} processing={isSaving}>
                            Add contract
                        </SubmitButton>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export default function CustomerContracts({
    workspace,
    contracts,
    filters,
    types,
    statuses,
    contractCan,
    documentCan,
    open: openOnLoad,
    opened,
}: {
    /** The contract a link asked to open (`?contract=`), if any. */
    open: string | null;
    /** That contract when the filters leave it out of the list. */
    opened: ContractRow | null;
    workspace: CustomerWorkspace;
    contracts: ContractRow[];
    filters: Filters;
    types: Option[];
    statuses: Option[];
    contractCan: Abilities;
    documentCan: Abilities;
}) {
    const { customer } = workspace;
    useWorkspaceBreadcrumbs(customer, {
        title: 'Contracts',
        href: contractsTab(customer.id),
    });
    const [openId, setOpenId] = useState<string | null>(openOnLoad);
    const [openTab, setOpenTab] = useState<ContractSheetTab>('overview');
    // Each opening starts the sheet afresh on its tab, even for the contract
    // whose sheet is still sliding away.
    const [openCount, setOpenCount] = useState(0);
    const [deleting, setDeleting] = useState<ContractRow | null>(null);
    const [isCreating, setIsCreating] = useState(false);
    const open =
        contracts.find((contract) => contract.id === openId) ??
        (opened?.id === openId ? opened : null);
    // Keeps the last contract on screen while its sheet slides away.
    const [shown, setShown] = useState<ContractRow | null>(open);

    if (open && open !== shown) {
        setShown(open);
    }

    const openContract = (
        contractId: string,
        tab: ContractSheetTab = 'overview',
    ) => {
        setOpenId(contractId);
        setOpenTab(tab);
        setOpenCount((count) => count + 1);
    };

    /**
     * Closes the sheet, and takes the contract out of the address, if a link
     * or adding it put it there, so reloading doesn't open it again.
     */
    const closeContract = () => {
        setOpenId(null);
        const url = new URL(window.location.href);

        if (url.searchParams.has('contract')) {
            url.searchParams.delete('contract');
            router.replace({
                url: `${url.pathname}${url.search}`,
                preserveScroll: true,
                preserveState: true,
            });
        }
    };

    const isFiltered = Boolean(filters.status || filters.type);
    const columns = buildColumns(statuses, {
        canManage: Boolean(contractCan.update || contractCan.delete),
        canDelete: Boolean(contractCan.delete),
        onOpen: (contract, tab) => openContract(contract.id, tab),
        onDelete: setDeleting,
    });
    const add = contractCan.create && (
        <Button size="sm" variant="outline" onClick={() => setIsCreating(true)}>
            New contract
        </Button>
    );

    return (
        <>
            <Head title={`${customer.name} · Contracts`} />
            <TabHeader
                title="Contracts"
                description="Agreements with this company and their signed copies."
                action={add}
            />

            {(contracts.length > 0 || isFiltered) && (
                <div className="mb-4 flex flex-wrap items-center gap-2">
                    <NativeSelect
                        aria-label="Status"
                        value={filters.status ?? ''}
                        onChange={(event) =>
                            visitWithQuery(
                                { status: event.target.value },
                                { only: RELOAD },
                            )
                        }
                        className="h-8 w-auto text-[13px]"
                    >
                        <option value="">Any status</option>
                        {statuses.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Type"
                        value={filters.type ?? ''}
                        onChange={(event) =>
                            visitWithQuery(
                                { type: event.target.value },
                                { only: RELOAD },
                            )
                        }
                        className="h-8 w-auto text-[13px]"
                    >
                        <option value="">Any type</option>
                        {types.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </NativeSelect>
                </div>
            )}

            {contracts.length > 0 ? (
                <DataTable
                    columns={columns}
                    data={contracts}
                    getRowId={(contract) => contract.id}
                    sort={{
                        column: filters.sort,
                        direction: filters.direction,
                    }}
                    onSortChange={(sort: DataTableSort) =>
                        visitWithQuery(
                            {
                                sort: sort.column,
                                direction: sort.direction,
                            },
                            { only: RELOAD },
                        )
                    }
                    onRowClick={(contract) => openContract(contract.id)}
                />
            ) : isFiltered ? (
                <EmptyState
                    title="No matching contracts"
                    description="Try another status or type."
                />
            ) : (
                <EmptyState
                    title="No contracts yet"
                    description={`Record your MSAs, NDAs and SLAs with ${customer.name}, with the signed copies attached.`}
                    action={add}
                />
            )}

            {shown && (
                <ContractSheet
                    key={`${shown.id}-${openCount}`}
                    customer={customer}
                    contract={shown}
                    open={open !== null}
                    initialTab={openTab}
                    types={types}
                    statuses={statuses}
                    contractCan={contractCan}
                    documentCan={documentCan}
                    reload={RELOAD}
                    onClose={closeContract}
                />
            )}

            {isCreating && (
                <CreateContractDialog
                    customerId={customer.id}
                    types={types}
                    statuses={statuses}
                    documentCan={documentCan}
                    onCreated={openContract}
                    onClose={() => setIsCreating(false)}
                />
            )}

            {deleting && (
                <ConfirmDelete
                    action={DeleteContractController.form(deleting.id)}
                    title={`Delete ${deleting.title}?`}
                    description="Its documents are deleted with it. This can't be undone."
                    trigger={null}
                    open
                    onOpenChange={(isOpen) => !isOpen && setDeleting(null)}
                    onSuccess={() => setDeleting(null)}
                />
            )}
        </>
    );
}
