import { Form, Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    ArchiveRestore,
    ArrowDown,
    ArrowUp,
    Check,
    ChevronRight,
    Eye,
    ListPlus,
    MoreVertical,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { toast } from 'sonner';
import { DataModelCover } from '@/components/custom-objects/data-model-cover';
import {
    ColumnHeader,
    SectionHeading,
    TableToolbar,
    normalise,
    quietButtonClass,
    tableBodyClass,
    tableRowClass,
} from '@/components/custom-objects/data-model-table';
import {
    ObjectGlyph,
    ObjectSource,
    objectIcons,
} from '@/components/custom-objects/object-icon';
import FormField from '@/components/form-field';
import HuePicker from '@/components/hue-picker';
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
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import {
    archive,
    destroy,
    edit,
    fields,
    overview,
    reorder,
    restore,
    store,
    update,
} from '@/routes/custom-objects';
import { edit as editTeam } from '@/routes/team';
import type { CustomObject } from '@/types';

/** A kind of record built into the app. */
type StandardObject = {
    key: string;
    label: string;
    icon: string;
    /** How many fields the app gives it. */
    fields_count: number;
    custom_fields_count: number;
    records_count: number;
};

type CustomObjectRow = CustomObject & {
    custom_fields_count: number;
    records_count: number;
};

/** One line of the table: a built-in object or one of the team's own. */
type Row = {
    key: string;
    label: string;
    icon: string | null;
    hue: number | null;
    source: 'Standard' | 'Custom';
    fields: number;
    records: number;
    /** The team's own object behind the row; a built-in one has none. */
    object: CustomObjectRow | null;
};

type SortColumn = 'label' | 'source' | 'fields' | 'records';

type Sort = { column: SortColumn; direction: 'asc' | 'desc' };

const columns: { key: SortColumn; label: string; align: 'left' | 'right' }[] = [
    { key: 'label', label: 'Name', align: 'left' },
    { key: 'source', label: 'App', align: 'left' },
    { key: 'fields', label: 'Fields', align: 'right' },
    { key: 'records', label: 'Records', align: 'right' },
];

/** Name, where it comes from, fields, records, then the row's action. */
const gridColumns = 'grid-cols-[minmax(0,1fr)_140px_80px_100px_36px]';

const saveOptions = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) => {
        const message = Object.values(errors)[0];

        if (message) {
            toast.error(message);
        }
    },
};

/**
 * The team's data model: every kind of record it works with, built in or its
 * own, with how many fields and records each has. Each opens its fields; the
 * team's own can also be edited, moved in the sidebar and archived from here.
 */
export default function CustomObjects({
    standardObjects,
    objects,
}: {
    standardObjects: StandardObject[];
    objects: CustomObjectRow[];
}) {
    const [creating, setCreating] = useState(false);
    const [search, setSearch] = useState('');
    const [showArchived, setShowArchived] = useState(true);
    const [sort, setSort] = useState<Sort>({
        column: 'label',
        direction: 'asc',
    });

    const rows = useMemo<Row[]>(
        () => [
            ...standardObjects.map((object) => ({
                key: object.key,
                label: object.label,
                icon: object.icon,
                hue: null,
                source: 'Standard' as const,
                fields: object.fields_count + object.custom_fields_count,
                records: object.records_count,
                object: null,
            })),
            ...objects.map((object) => ({
                key: object.id,
                label: object.name_plural,
                icon: object.icon,
                hue: object.hue,
                source: 'Custom' as const,
                // Every record of a custom object has a name of its own.
                fields: object.custom_fields_count + 1,
                records: object.records_count,
                object,
            })),
        ],
        [standardObjects, objects],
    );

    const visibleRows = useMemo(() => {
        const term = normalise(search);
        const flip = sort.direction === 'asc' ? 1 : -1;

        return rows
            .filter(
                (row) =>
                    (showArchived || !row.object?.is_archived) &&
                    (normalise(row.label).includes(term) ||
                        normalise(row.source).includes(term)),
            )
            .sort((a, b) => {
                const [left, right] = [a[sort.column], b[sort.column]];
                const order =
                    typeof left === 'number' && typeof right === 'number'
                        ? left - right
                        : String(left).localeCompare(String(right));

                return (order || a.label.localeCompare(b.label)) * flip;
            });
    }, [rows, search, showArchived, sort]);

    const live = objects.filter((object) => !object.is_archived);

    const move = (object: CustomObjectRow, direction: -1 | 1) => {
        const ids = live.map((item) => item.id);
        const from = ids.indexOf(object.id);
        const to = from + direction;

        if (to < 0 || to >= ids.length) {
            return;
        }

        [ids[from], ids[to]] = [ids[to], ids[from]];

        router.put(reorder.url(), { ids }, saveOptions);
    };

    const cover = ['customer', 'ticket', 'project', 'contact']
        .map((key) => rows.find((row) => row.key === key))
        .filter((row) => row !== undefined)
        .map((row) => ({
            label: row.label,
            icon: row.icon,
            hue: row.hue,
            isStandard: row.source === 'Standard',
            fields: row.fields,
            records: row.records,
        }));

    return (
        <>
            <Head title="Data model" />

            <h1 className="sr-only">Data model</h1>

            <DataModelCover objects={cover} />

            <section>
                <SectionHeading
                    title="Objects"
                    description="Manage objects, fields and links"
                />

                <TableToolbar
                    search={search}
                    onSearch={setSearch}
                    placeholder="Search for an object..."
                    showArchived={showArchived}
                    onShowArchived={setShowArchived}
                />

                <div className="overflow-x-auto">
                    <div role="table" className="min-w-[520px] text-[13px]">
                        <div
                            role="row"
                            className={cn(
                                'grid border-b border-border/70',
                                gridColumns,
                            )}
                        >
                            {columns.map((column) => (
                                <ColumnHeader
                                    key={column.key}
                                    label={column.label}
                                    align={column.align}
                                    direction={
                                        sort.column === column.key
                                            ? sort.direction
                                            : null
                                    }
                                    onSort={() =>
                                        setSort({
                                            column: column.key,
                                            direction:
                                                sort.direction === 'asc'
                                                    ? 'desc'
                                                    : 'asc',
                                        })
                                    }
                                />
                            ))}
                            <div role="columnheader" />
                        </div>

                        <div role="rowgroup" className={tableBodyClass}>
                            {visibleRows.map((row) => (
                                <ObjectRow
                                    key={row.key}
                                    row={row}
                                    isFirst={row.key === live[0]?.id}
                                    isLast={row.key === live.at(-1)?.id}
                                    onMove={(direction) =>
                                        row.object &&
                                        move(row.object, direction)
                                    }
                                />
                            ))}
                        </div>
                    </div>
                </div>
                <div className="flex justify-end pt-2">
                    <button
                        type="button"
                        onClick={() => setCreating(true)}
                        className={cn(quietButtonClass, 'h-6')}
                    >
                        <Plus className="size-3.5" strokeWidth={1.6} />
                        Add object
                    </button>
                </div>
            </section>

            <section>
                <SectionHeading
                    title="Visualise data model"
                    description="See your data structure as an interactive diagram"
                />
                <Link href={overview()} className={cn(quietButtonClass, 'h-8')}>
                    <Eye className="size-3.5" strokeWidth={1.6} />
                    Visualise
                </Link>
            </section>

            {creating && <ObjectDialog onClose={() => setCreating(false)} />}
        </>
    );
}

CustomObjects.layout = {
    breadcrumbs: [
        { title: 'Workspace', href: editTeam() },
        { title: 'Objects', href: edit() },
    ],
    title: 'Data model',
    column: 'centered',
};

/**
 * One object. A live one opens its fields wherever the row is clicked; one of
 * the team's own also has a menu, and an archived one has only the menu.
 */
function ObjectRow({
    row,
    isFirst,
    isLast,
    onMove,
}: {
    row: Row;
    isFirst: boolean;
    isLast: boolean;
    onMove: (direction: -1 | 1) => void;
}) {
    const [editing, setEditing] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [processing, setProcessing] = useState(false);
    const { object } = row;
    const isArchived = object?.is_archived ?? false;

    return (
        <div
            role="row"
            className={cn(
                tableRowClass,
                gridColumns,
                !isArchived && 'hover:bg-foreground/[0.04]',
            )}
        >
            <div
                role="cell"
                className={cn(
                    'flex min-w-0 items-center gap-2 px-2',
                    isArchived && 'text-subtle-foreground',
                )}
            >
                <ObjectGlyph
                    icon={row.icon}
                    hue={row.hue}
                    className={cn(isArchived && 'opacity-60')}
                />
                {isArchived ? (
                    <span className="truncate" title={row.label}>
                        {row.label}
                    </span>
                ) : (
                    <Link
                        href={fields(row.key)}
                        title={row.label}
                        className="truncate outline-none after:absolute after:inset-0 after:rounded-md focus-visible:after:ring-2 focus-visible:after:ring-ring/50"
                    >
                        {row.label}
                    </Link>
                )}
                {isArchived && (
                    <span className="shrink-0 text-subtle-foreground/70">
                        Archived
                    </span>
                )}
            </div>
            <div role="cell" className="px-2">
                <ObjectSource isStandard={object === null} />
            </div>
            <div
                role="cell"
                className="px-2 text-right text-muted-foreground tabular-nums"
            >
                {row.fields.toLocaleString()}
            </div>
            <div
                role="cell"
                className="px-2 text-right text-muted-foreground tabular-nums"
            >
                {row.records.toLocaleString()}
            </div>
            <div role="cell" className="flex justify-center pr-1 pl-2">
                {object === null ? (
                    <ChevronRight
                        aria-hidden
                        className="size-4 text-subtle-foreground"
                        strokeWidth={1.6}
                    />
                ) : (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon-xs"
                                className="relative text-subtle-foreground"
                                aria-label={`More for ${row.label}`}
                            >
                                <MoreVertical strokeWidth={1.6} />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-52">
                            {!isArchived && (
                                <DropdownMenuItem asChild>
                                    <Link href={fields(object.id)}>
                                        <ListPlus />
                                        Fields
                                    </Link>
                                </DropdownMenuItem>
                            )}
                            <DropdownMenuItem onSelect={() => setEditing(true)}>
                                <Pencil />
                                Edit
                            </DropdownMenuItem>
                            {isArchived ? (
                                <>
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            router.post(
                                                restore.url(object.id),
                                                {},
                                                saveOptions,
                                            )
                                        }
                                    >
                                        <ArchiveRestore />
                                        Restore
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        variant="destructive"
                                        onSelect={() => setDeleting(true)}
                                    >
                                        <Trash2 />
                                        Delete
                                    </DropdownMenuItem>
                                </>
                            ) : (
                                <>
                                    <DropdownMenuItem
                                        disabled={isFirst}
                                        onSelect={() => onMove(-1)}
                                    >
                                        <ArrowUp />
                                        Move up in the sidebar
                                    </DropdownMenuItem>
                                    <DropdownMenuItem
                                        disabled={isLast}
                                        onSelect={() => onMove(1)}
                                    >
                                        <ArrowDown />
                                        Move down in the sidebar
                                    </DropdownMenuItem>
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            router.post(
                                                archive.url(object.id),
                                                {},
                                                saveOptions,
                                            )
                                        }
                                    >
                                        <Archive />
                                        Archive
                                    </DropdownMenuItem>
                                </>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>

            {object && editing && (
                <ObjectDialog
                    object={object}
                    onClose={() => setEditing(false)}
                />
            )}

            {object && (
                <Dialog open={deleting} onOpenChange={setDeleting}>
                    <DialogContent>
                        <DialogTitle>Delete {object.name_plural}?</DialogTitle>
                        <DialogDescription>
                            The object and everything in it will be gone for
                            good, and can&apos;t be restored.
                        </DialogDescription>
                        <DialogFooter className="gap-2">
                            <Button
                                variant="ghost"
                                onClick={() => setDeleting(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                variant="destructive"
                                disabled={processing}
                                onClick={() =>
                                    router.delete(destroy.url(object.id), {
                                        ...saveOptions,
                                        onStart: () => setProcessing(true),
                                        onFinish: () => setProcessing(false),
                                        onSuccess: () => setDeleting(false),
                                    })
                                }
                            >
                                Delete
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            )}
        </div>
    );
}

/**
 * Adds an object, or edits one: what one record and several are called, what
 * it is for, and how it looks in the sidebar.
 */
function ObjectDialog({
    object,
    onClose,
}: {
    object?: CustomObject;
    onClose: () => void;
}) {
    const [name, setName] = useState(object?.name ?? '');
    const [namePlural, setNamePlural] = useState(object?.name_plural ?? '');
    const [description, setDescription] = useState(object?.description ?? '');
    const [icon, setIcon] = useState(object?.icon ?? 'box');
    const [hue, setHue] = useState<number | null | undefined>(
        object ? object.hue : undefined,
    );

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh]">
                <DialogTitle>
                    {object ? 'Edit object' : 'New object'}
                </DialogTitle>
                <DialogDescription>
                    {object
                        ? 'Renaming an object keeps its records and fields.'
                        : 'An object gets its own list in the sidebar. You add its fields afterwards.'}
                </DialogDescription>
                <Form
                    {...(object ? update.form(object.id) : store.form())}
                    transform={() => ({
                        name: name.trim(),
                        name_plural: namePlural.trim(),
                        description: description.trim() || null,
                        icon,
                        ...(hue === undefined ? {} : { hue }),
                    })}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="space-y-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogBody className="space-y-5">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="object-name"
                                        label="One is called"
                                        error={errors.name}
                                    >
                                        <Input
                                            id="object-name"
                                            value={name}
                                            onChange={(event) =>
                                                setName(event.target.value)
                                            }
                                            maxLength={50}
                                            placeholder="Vehicle"
                                            required
                                            autoFocus
                                        />
                                    </FormField>
                                    <FormField
                                        id="object-name-plural"
                                        label="Several are called"
                                        error={errors.name_plural}
                                    >
                                        <Input
                                            id="object-name-plural"
                                            value={namePlural}
                                            onChange={(event) =>
                                                setNamePlural(
                                                    event.target.value,
                                                )
                                            }
                                            maxLength={50}
                                            placeholder="Vehicles"
                                            required
                                        />
                                    </FormField>
                                </div>

                                <FormField
                                    id="object-description"
                                    label="Description"
                                    hint="Optional. Shown above the object's list."
                                    error={errors.description}
                                >
                                    <Input
                                        id="object-description"
                                        value={description}
                                        onChange={(event) =>
                                            setDescription(event.target.value)
                                        }
                                        maxLength={255}
                                    />
                                </FormField>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid content-start gap-1.5">
                                        <span className="text-sm font-medium">
                                            Colour
                                        </span>
                                        <HuePicker
                                            value={hue}
                                            onChange={setHue}
                                        />
                                    </div>
                                    <div className="grid content-start gap-1.5">
                                        <span className="text-sm font-medium">
                                            Icon
                                        </span>
                                        <div className="flex flex-wrap gap-1">
                                            {Object.entries(objectIcons).map(
                                                ([key, Icon]) => (
                                                    <button
                                                        key={key}
                                                        type="button"
                                                        aria-label={key}
                                                        aria-pressed={
                                                            icon === key
                                                        }
                                                        onClick={() =>
                                                            setIcon(key)
                                                        }
                                                        className={cn(
                                                            'flex size-7 items-center justify-center rounded-md border text-muted-foreground',
                                                            icon === key &&
                                                                'border-primary bg-primary/8 text-foreground',
                                                        )}
                                                    >
                                                        <Icon className="size-3.5" />
                                                    </button>
                                                ),
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </DialogBody>

                            <DialogFooter className="gap-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <SubmitButton
                                    icon={object ? Check : Plus}
                                    processing={processing}
                                >
                                    {object ? 'Save' : 'Add object'}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
