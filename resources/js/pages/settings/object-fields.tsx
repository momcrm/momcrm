import {
    Form,
    Head,
    Link,
    router,
    setLayoutProps,
    usePage,
} from '@inertiajs/react';
import {
    AlignLeft,
    Archive,
    ArchiveRestore,
    ArrowDown,
    ArrowDownLeft,
    ArrowUp,
    ArrowUpRight,
    Calendar,
    Check,
    ChevronRight,
    CircleDollarSign,
    Hash,
    Link2,
    List,
    ListTree,
    MoreVertical,
    Palette,
    Pencil,
    Plus,
    Settings,
    Smile,
    SquareCheck,
    Tag,
    Tags,
    Trash2,
    Type,
    UserRound,
    UsersRound,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState, useSyncExternalStore } from 'react';
import { toast } from 'sonner';
import {
    ColumnHeader,
    SectionHeading,
    TableToolbar,
    normalise,
    quietButtonClass,
    tableBodyClass,
    tableRowClass,
} from '@/components/custom-objects/data-model-table';
import type { SortDirection } from '@/components/custom-objects/data-model-table';
import {
    ObjectGlyph,
    ObjectSource,
    objectIcons,
} from '@/components/custom-objects/object-icon';
import FormField from '@/components/form-field';
import { HeaderActions } from '@/components/header-actions';
import HuePicker, { HUE_CHOICES, hueLabel } from '@/components/hue-picker';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Label } from '@/components/ui/label';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';
import {
    archive,
    destroy,
    reorder,
    restore,
    store,
    update,
} from '@/routes/custom-fields';
import {
    archive as archiveObject,
    edit as editObjects,
    fields as objectPage,
    update as updateObject,
} from '@/routes/custom-objects';
import { edit as editTeam } from '@/routes/team';
import type {
    CustomField,
    CustomFieldTarget,
    CustomFieldType,
    Option,
} from '@/types';

type TypeOption = {
    value: CustomFieldType;
    label: string;
    has_options: boolean;
};

/** An option being edited; one not saved yet has no id. */
type DraftOption = { id: string | null; name: string; hue: number | null };

const saveOptions = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) => {
        const message = Object.values(errors)[0];

        if (message) {
            toast.error(message);
        }
    },
};

type ObjectHeader = {
    /** A built-in kind ("ticket") or a custom object's id. */
    key: string;
    /** What one record is called, such as "Vehicle". */
    name: string;
    /** What several are called, such as "Vehicles". */
    label: string;
    description: string | null;
    icon: string | null;
    hue: number | null;
    /** Built into the app, so it and its own fields cannot be changed. */
    is_standard: boolean;
    /** The page that lists its records, if it has one. */
    records_url: string | null;
};

/** An object as another object's page names it. */
type CatalogObject = {
    key: string;
    label: string;
    icon: string | null;
    hue: number | null;
};

type BuiltInField = {
    name: string;
    type: string;
    /** The object the field links to, if it links to one. */
    links_to: string | null;
};

/**
 * The other end of a link that points at this object: a field here in name,
 * listing the records that link back.
 */
type IncomingLink = {
    /** The object the link is on. */
    object: string;
    /** What the link is called there. */
    field: string;
    /** What this end is called. */
    name: string;
    icon: string | null;
    is_standard: boolean;
    /** The team's own link, which can be edited from this end too. */
    custom_field: CustomField | null;
    /** The other links on the object the link is on, which this end could skip through to. */
    junction_options: JunctionOption[];
};

/**
 * A link a has-many end can skip through to, which makes the object in
 * between a junction and the link many-to-many.
 */
type JunctionOption = Option & {
    /** The object that link points at, unless it is archived. */
    object: string | null;
};

/**
 * Which end of a link a row is: the field itself, on the object whose
 * records hold the linked record, or the end on the object linked to.
 */
type LinkEnd = 'own' | 'other';

type RelationType = 'belongs_to' | 'has_many';

/** A further kind of record a link can point at, as it is being edited. */
type DraftDestination = {
    /** The object: a built-in kind or a custom object's id. */
    key: string;
    /** What the link's end there is called. */
    name: string;
    icon: string | null;
};

/** One line of the Links or the Fields table. */
type Row = {
    id: string;
    name: string;
    /** Said after the name, in grey: the object at the other end of a link. */
    detail: string | null;
    /** The object at the other end of a link. */
    other: CatalogObject | null;
    /** The icon a link's end was given, in place of the other object's. */
    icon: string | null;
    /** Which end of its link the row is. */
    end: LinkEnd;
    isStandard: boolean;
    type: string;
    typeIcon: LucideIcon;
    /** The team's own field behind the row, which can be edited here. */
    field: CustomField | null;
    /** The links this end of a link could skip through to. */
    junctionOptions: JunctionOption[];
};

type SortColumn = 'name' | 'app' | 'type';

type Sort = { column: SortColumn; direction: SortDirection } | null;

type Tab = 'fields' | 'settings';

/** Name, where it comes from, its type, then the row's action. */
const gridColumns = 'grid-cols-[minmax(0,1fr)_148px_148px_36px]';

/** The icon for each kind of field, by what the type is called. */
const typeIcons: Record<string, LucideIcon> = {
    Text: Type,
    'Long text': AlignLeft,
    Choice: Tag,
    Select: Tag,
    'Multi-select': Tags,
    Labels: Tags,
    'Team member': UserRound,
    'Team members': UsersRound,
    Group: UsersRound,
    Date: Calendar,
    Number: Hash,
    Money: CircleDollarSign,
    Checkbox: SquareCheck,
    Colour: Palette,
    Icon: Smile,
    'Line items': List,
    'Record link': Link2,
};

/**
 * Tells React when the part of the address after # changes, which is where
 * the open tab is kept so a link can lead straight to Settings.
 */
function subscribeToHash(notify: () => void): () => void {
    window.addEventListener('hashchange', notify);

    return () => window.removeEventListener('hashchange', notify);
}

/** The object a custom field links to: a built-in kind or a custom object's id. */
function linkedObjectKey(field: CustomField): string | null {
    if (field.relation === null || field.relation === 'member') {
        return null;
    }

    return field.relation === 'record'
        ? field.relation_object_id
        : field.relation;
}

/** The object a custom field is on: a built-in kind or a custom object's id. */
function fieldObjectKey(field: CustomField): string {
    return field.object_id ?? field.target;
}

/**
 * What a link's row says after its name: the object at the other end, unless
 * the name already says it.
 */
function detailFor(name: string, other: CatalogObject | null): string | null {
    return other && normalise(other.label) !== normalise(name)
        ? other.label
        : null;
}

/**
 * One object of the team's data model. Its Fields tab lists the links
 * between it and other objects, each from this object's end, then its fields: those the app gives it,
 * which are fixed, and the custom fields the team has added, which are
 * managed here. Its Settings tab says what it is called and, for one of the
 * team's own, lets that be changed and the object archived.
 */
export default function ObjectFields({
    object,
    current,
    currentObject,
    builtInFields,
    catalog,
    incomingLinks,
    types,
    fields,
}: {
    object: ObjectHeader;
    current: CustomFieldTarget;
    /** The custom object whose fields are open, when `current` is `record`. */
    currentObject: string | null;
    builtInFields: BuiltInField[];
    /** Every object a link can lead to or come from. */
    catalog: CatalogObject[];
    incomingLinks: IncomingLink[];
    types: TypeOption[];
    fields: CustomField[];
}) {
    const here: CatalogObject = {
        key: object.key,
        label: object.label,
        icon: object.icon,
        hue: object.hue,
    };
    const hash = useSyncExternalStore(
        subscribeToHash,
        () => window.location.hash,
        () => '',
    );
    const [chosenTab, setChosenTab] = useState<Tab | null>(null);
    const tab = chosenTab ?? (hash === '#settings' ? 'settings' : 'fields');
    const [creating, setCreating] = useState<CustomFieldType | null>(null);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Workspace', href: editTeam() },
            { title: 'Objects', href: editObjects() },
            { title: object.label, href: objectPage(object.key) },
        ],
        title: object.label,
        titleIcon: { icon: object.icon, hue: object.hue },
        column: 'full',
    });

    const openTab = (next: Tab) => {
        setChosenTab(next);
        window.history.replaceState(
            window.history.state,
            '',
            next === 'fields'
                ? window.location.pathname + window.location.search
                : `#${next}`,
        );
    };

    const objectByKey = new Map(catalog.map((other) => [other.key, other]));
    const typeLabel = (type: CustomFieldType) =>
        types.find((option) => option.value === type)?.label ?? type;

    const linkRows: Row[] = [
        ...builtInFields
            .filter((field) => field.links_to !== null)
            .map((field) => {
                const other = objectByKey.get(field.links_to ?? '') ?? null;

                return {
                    id: `built-in-${field.name}`,
                    name: field.name,
                    detail: detailFor(field.name, other),
                    other,
                    icon: null,
                    end: 'own' as const,
                    isStandard: true,
                    type: 'Belongs to',
                    typeIcon: ArrowUpRight,
                    field: null,
                    junctionOptions: [],
                };
            }),
        ...fields
            .filter((field) => linkedObjectKey(field) !== null)
            .map((field) => {
                const other =
                    objectByKey.get(linkedObjectKey(field) ?? '') ?? null;
                /** Every kind of record the link can point at. */
                const kinds = field.destinations.flatMap(
                    (destination) =>
                        objectByKey.get(destination.key ?? '')?.label ?? [],
                );

                return {
                    id: field.id,
                    name: field.name,
                    detail:
                        kinds.length > 1
                            ? kinds.join(', ')
                            : detailFor(field.name, other),
                    other,
                    icon: field.icon,
                    end: 'own' as const,
                    isStandard: false,
                    type: 'Belongs to',
                    typeIcon: ArrowUpRight,
                    field,
                    junctionOptions: [],
                };
            }),
        ...incomingLinks.map((link) => {
            const between = objectByKey.get(link.object) ?? null;
            const far = link.junction_options.find(
                (option) =>
                    option.value === link.custom_field?.junction_field_id,
            );
            /** A link through a junction object lists what is on its far side. */
            const other = far
                ? (objectByKey.get(far.object ?? '') ?? between)
                : between;

            return {
                id: `from-${link.object}-${link.field}`,
                name: link.name,
                detail:
                    far && between
                        ? [detailFor(link.name, other), `via ${between.label}`]
                              .filter((part) => part !== null)
                              .join(' ')
                        : detailFor(link.name, other),
                other,
                icon: link.icon,
                end: 'other' as const,
                isStandard: link.is_standard,
                type: 'Has many',
                typeIcon: ArrowDownLeft,
                field: link.custom_field,
                junctionOptions: link.junction_options,
            };
        }),
    ];

    const fieldRows: Row[] = [
        ...builtInFields
            .filter((field) => field.links_to === null)
            .map((field) => ({
                id: `built-in-${field.name}`,
                name: field.name,
                detail: null,
                other: null,
                icon: null,
                end: 'own' as const,
                isStandard: true,
                type: field.type,
                typeIcon: typeIcons[field.type] ?? Type,
                field: null,
                junctionOptions: [],
            })),
        ...fields
            .filter((field) => linkedObjectKey(field) === null)
            .map((field) => {
                const type =
                    field.relation === 'member'
                        ? 'Team member'
                        : typeLabel(field.type);

                return {
                    id: field.id,
                    name: field.name,
                    detail: null,
                    other: null,
                    icon: null,
                    end: 'own' as const,
                    isStandard: false,
                    type,
                    typeIcon: typeIcons[type] ?? Type,
                    field,
                    junctionOptions: [],
                };
            }),
    ];

    /**
     * Swaps a field with the one before or after it in the same table. The
     * two tables share one order, the order records show their fields in.
     */
    const move = (field: CustomField, direction: -1 | 1, table: Row[]) => {
        const group = table.flatMap((row) =>
            row.field && row.end === 'own' && !row.field.is_archived
                ? [row.field.id]
                : [],
        );
        const neighbour = group[group.indexOf(field.id) + direction];

        if (neighbour === undefined) {
            return;
        }

        const ids = fields
            .filter((item) => !item.is_archived)
            .map((item) => item.id);
        const [from, to] = [ids.indexOf(field.id), ids.indexOf(neighbour)];

        [ids[from], ids[to]] = [ids[to], ids[from]];

        router.put(
            reorder.url(),
            { target: current, object_id: currentObject, ids },
            saveOptions,
        );
    };

    return (
        <>
            <Head title={`${object.label} · Data model`} />

            <h1 className="sr-only">{object.label}</h1>

            <HeaderActions>
                {object.records_url && (
                    <Link
                        href={object.records_url}
                        className="hidden h-7 items-center gap-1 rounded-md px-2 text-[13px] font-medium whitespace-nowrap text-muted-foreground transition-colors hover:bg-foreground/[0.04] sm:inline-flex"
                    >
                        <ArrowUpRight className="size-3.5" strokeWidth={1.6} />
                        See records
                    </Link>
                )}
                {tab === 'fields' && (
                    <Button
                        size="sm"
                        className="h-7 gap-1 px-2 text-[13px]"
                        onClick={() => setCreating('text')}
                    >
                        <Plus className="size-3.5!" />
                        New field
                    </Button>
                )}
            </HeaderActions>

            <div
                role="tablist"
                className="sticky top-[46px] z-10 flex h-10 shrink-0 justify-center gap-1 border-b bg-background px-3"
            >
                {(
                    [
                        { key: 'fields', label: 'Fields', icon: ListTree },
                        { key: 'settings', label: 'Settings', icon: Settings },
                    ] as const
                ).map(({ key, label, icon: Icon }) => (
                    <button
                        key={key}
                        type="button"
                        role="tab"
                        aria-selected={tab === key}
                        onClick={() => openTab(key)}
                        className={cn(
                            'group relative flex items-center outline-none',
                            tab === key &&
                                'after:absolute after:inset-x-0 after:-bottom-px after:h-px after:bg-foreground',
                        )}
                    >
                        <span
                            className={cn(
                                'flex h-6 items-center gap-1 rounded-md px-2 text-[13px] font-medium transition-colors group-hover:bg-foreground/[0.04] group-focus-visible:ring-2 group-focus-visible:ring-ring/50',
                                tab === key
                                    ? 'text-foreground'
                                    : 'text-muted-foreground',
                            )}
                        >
                            <Icon className="size-4" strokeWidth={1.6} />
                            {label}
                        </span>
                    </button>
                ))}
            </div>

            <div className="mx-auto flex w-full max-w-[760px] flex-col gap-8 px-4 pt-6 pb-20 sm:px-8">
                {tab === 'fields' ? (
                    <>
                        <section>
                            <SectionHeading
                                title="Links"
                                description="Links between this object and other objects. Each has a field at both ends."
                            />
                            <FieldsTable
                                rows={linkRows}
                                typeColumn="Relation type"
                                types={types}
                                here={here}
                                catalog={catalog}
                                onMove={(field, direction) =>
                                    move(field, direction, linkRows)
                                }
                            />
                            <div className="flex justify-end pt-2">
                                <button
                                    type="button"
                                    onClick={() => setCreating('relation')}
                                    className={cn(quietButtonClass, 'h-6')}
                                >
                                    <Plus
                                        className="size-3.5"
                                        strokeWidth={1.6}
                                    />
                                    Add link
                                </button>
                            </div>
                        </section>

                        <section>
                            <SectionHeading
                                title="Fields"
                                description={`The fields on every ${object.name.toLowerCase()}. The built-in ones are fixed; your own can be added, edited and put in the order records show them in.`}
                            />
                            <FieldsTable
                                rows={fieldRows}
                                typeColumn="Data type"
                                types={types}
                                here={here}
                                catalog={catalog}
                                onMove={(field, direction) =>
                                    move(field, direction, fieldRows)
                                }
                            />
                            <div className="flex justify-end pt-2">
                                <button
                                    type="button"
                                    onClick={() => setCreating('text')}
                                    className={cn(quietButtonClass, 'h-6')}
                                >
                                    <Plus
                                        className="size-3.5"
                                        strokeWidth={1.6}
                                    />
                                    Add field
                                </button>
                            </div>
                        </section>
                    </>
                ) : (
                    <ObjectSettings
                        key={object.key}
                        object={object}
                        onSave={() => openTab('settings')}
                    />
                )}
            </div>

            {creating && (
                <FieldDialog
                    target={current}
                    objectId={currentObject}
                    types={types}
                    here={here}
                    singular={object.name}
                    catalog={catalog}
                    initialType={creating}
                    onClose={() => setCreating(null)}
                />
            )}
        </>
    );
}

/**
 * A table of an object's links or fields, with its own search, filter and
 * sorting. Until a column is chosen, rows are in the order records show
 * them: built-in ones first, then the team's own.
 */
function FieldsTable({
    rows,
    typeColumn,
    types,
    here,
    catalog,
    onMove,
}: {
    rows: Row[];
    /** What the third column is called: "Relation type" for links, "Data type" for fields. */
    typeColumn: string;
    types: TypeOption[];
    /** The object whose page this is. */
    here: CatalogObject;
    catalog: CatalogObject[];
    onMove: (field: CustomField, direction: -1 | 1) => void;
}) {
    const [search, setSearch] = useState('');
    const [showArchived, setShowArchived] = useState(true);
    const [sort, setSort] = useState<Sort>(null);

    const term = normalise(search);
    const sortValue = (row: Row) =>
        sort?.column === 'app'
            ? row.isStandard
                ? 'Standard'
                : 'Custom'
            : sort?.column === 'type'
              ? row.type
              : row.name;

    const filtered = rows.filter(
        (row) =>
            (showArchived || !row.field?.is_archived) &&
            normalise(`${row.name} ${row.detail ?? ''}`).includes(term),
    );
    const visible = sort
        ? filtered.toSorted(
              (a, b) =>
                  (sortValue(a).localeCompare(sortValue(b)) ||
                      a.name.localeCompare(b.name)) *
                  (sort.direction === 'asc' ? 1 : -1),
          )
        : filtered;

    const movable = rows.flatMap((row) =>
        row.field && row.end === 'own' && !row.field.is_archived
            ? [row.field.id]
            : [],
    );

    /** Up, then down, then back to the order records use. */
    const sortBy = (column: SortColumn) =>
        setSort(
            sort?.column !== column
                ? { column, direction: 'asc' }
                : sort.direction === 'asc'
                  ? { column, direction: 'desc' }
                  : null,
        );

    return (
        <>
            <TableToolbar
                search={search}
                onSearch={setSearch}
                placeholder="Search a field..."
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
                        {(
                            [
                                ['name', 'Name'],
                                ['app', 'App'],
                                ['type', typeColumn],
                            ] as const
                        ).map(([column, label]) => (
                            <ColumnHeader
                                key={column}
                                label={label}
                                direction={
                                    sort?.column === column
                                        ? sort.direction
                                        : null
                                }
                                onSort={() => sortBy(column)}
                            />
                        ))}
                        <div role="columnheader" />
                    </div>

                    <div role="rowgroup" className={tableBodyClass}>
                        {visible.map((row) => (
                            <FieldRow
                                key={row.id}
                                row={row}
                                types={types}
                                here={here}
                                catalog={catalog}
                                isFirst={row.field?.id === movable[0]}
                                isLast={row.field?.id === movable.at(-1)}
                                onMove={(direction) =>
                                    row.field && onMove(row.field, direction)
                                }
                            />
                        ))}
                    </div>
                </div>
            </div>
        </>
    );
}

/**
 * One link or field. A built-in one only says what it is, and a link leads
 * to the object at its other end. One of the team's own opens for editing
 * and has a menu to move or archive it; archived, the menu restores or
 * deletes it. A link of the team's can be edited and archived from either
 * end, and is moved from the end that is its field.
 */
function FieldRow({
    row,
    types,
    here,
    catalog,
    isFirst,
    isLast,
    onMove,
}: {
    row: Row;
    types: TypeOption[];
    here: CatalogObject;
    catalog: CatalogObject[];
    isFirst: boolean;
    isLast: boolean;
    onMove: (direction: -1 | 1) => void;
}) {
    const [editing, setEditing] = useState(false);
    const [deleting, setDeleting] = useState(false);
    const [processing, setProcessing] = useState(false);
    const { field, other } = row;
    const isArchived = field?.is_archived ?? false;
    const TypeIcon = row.typeIcon;
    const opensObject = field === null && other !== null;

    return (
        <div
            role="row"
            className={cn(
                tableRowClass,
                gridColumns,
                (opensObject || (field && !isArchived)) &&
                    'hover:bg-foreground/[0.04]',
            )}
        >
            <div
                role="cell"
                className={cn(
                    'flex min-w-0 items-center gap-2 px-2',
                    isArchived && 'text-subtle-foreground',
                )}
            >
                {other ? (
                    <ObjectGlyph
                        icon={row.icon ?? other.icon}
                        hue={other.hue}
                        className={cn(isArchived && 'opacity-60')}
                    />
                ) : (
                    <TypeIcon
                        aria-hidden
                        className={cn(
                            'size-4 shrink-0',
                            isArchived && 'opacity-60',
                        )}
                        strokeWidth={1.6}
                    />
                )}
                <div className="flex min-w-0 items-center gap-1">
                    {field && !isArchived ? (
                        <button
                            type="button"
                            title={row.name}
                            onClick={() => setEditing(true)}
                            className="truncate outline-none after:absolute after:inset-0 after:rounded-md focus-visible:after:ring-2 focus-visible:after:ring-ring/50"
                        >
                            {row.name}
                        </button>
                    ) : opensObject ? (
                        <Link
                            href={objectPage(other.key)}
                            title={row.name}
                            className="truncate underline decoration-border-strong underline-offset-[3px] outline-none after:absolute after:inset-0 after:rounded-md focus-visible:after:ring-2 focus-visible:after:ring-ring/50"
                        >
                            {row.name}
                        </Link>
                    ) : (
                        <span className="truncate" title={row.name}>
                            {row.name}
                        </span>
                    )}
                    {row.detail !== null &&
                        (field && other && !isArchived ? (
                            <Link
                                href={objectPage(other.key)}
                                className="relative shrink-0 text-subtle-foreground/80 hover:underline"
                            >
                                · {row.detail}
                            </Link>
                        ) : (
                            <span className="shrink-0 text-subtle-foreground/80">
                                · {row.detail}
                            </span>
                        ))}
                    {isArchived && (
                        <span className="shrink-0 text-subtle-foreground/70">
                            {row.detail !== null && '· '}Archived
                        </span>
                    )}
                </div>
            </div>
            <div role="cell" className="px-2">
                <ObjectSource isStandard={row.isStandard} />
            </div>
            <div
                role="cell"
                className={cn(
                    'flex min-w-0 items-center gap-2 px-2',
                    (other || isArchived) && 'text-muted-foreground',
                )}
            >
                <span className="flex size-4 shrink-0 items-center justify-center rounded-[4px] border bg-card text-primary/70">
                    <TypeIcon className="size-2.5" strokeWidth={2} />
                </span>
                <span className="truncate">{row.type}</span>
            </div>
            <div role="cell" className="flex justify-center pr-1 pl-2">
                {field ? (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon-xs"
                                className="relative text-subtle-foreground"
                                aria-label={`More for ${row.name}`}
                            >
                                <MoreVertical strokeWidth={1.6} />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-40">
                            <DropdownMenuItem onSelect={() => setEditing(true)}>
                                <Pencil />
                                Edit
                            </DropdownMenuItem>
                            {isArchived ? (
                                <>
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            router.post(
                                                restore.url(field.id),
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
                                    {row.end === 'own' && (
                                        <>
                                            <DropdownMenuItem
                                                disabled={isFirst}
                                                onSelect={() => onMove(-1)}
                                            >
                                                <ArrowUp />
                                                Move up
                                            </DropdownMenuItem>
                                            <DropdownMenuItem
                                                disabled={isLast}
                                                onSelect={() => onMove(1)}
                                            >
                                                <ArrowDown />
                                                Move down
                                            </DropdownMenuItem>
                                        </>
                                    )}
                                    <DropdownMenuSeparator />
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            router.post(
                                                archive.url(field.id),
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
                ) : (
                    opensObject && (
                        <ChevronRight
                            aria-hidden
                            className="size-4 text-subtle-foreground"
                            strokeWidth={1.6}
                        />
                    )
                )}
            </div>

            {field && editing && (
                <FieldDialog
                    target={field.target}
                    types={types}
                    here={here}
                    catalog={catalog}
                    field={field}
                    end={row.end}
                    junctionOptions={row.junctionOptions}
                    onClose={() => setEditing(false)}
                />
            )}

            {field && (
                <Dialog open={deleting} onOpenChange={setDeleting}>
                    <DialogContent>
                        <DialogTitle>Delete {row.name}?</DialogTitle>
                        <DialogDescription>
                            {other
                                ? `The link will be gone from both ${here.label} and ${other.label}, along with what their records hold for it, and can't be restored.`
                                : "The field and every value records hold for it will be gone for good, and can't be restored."}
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
                                    router.delete(destroy.url(field.id), {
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

const inputClass =
    'h-8 w-full rounded-md border bg-foreground/[0.02] px-2 text-[13px] outline-none focus:border-primary disabled:text-muted-foreground';

const inputLabelClass =
    'mb-1 block text-[11px] leading-[13px] font-semibold text-subtle-foreground/80';

/**
 * The Settings tab: what the object is called and how it looks, and, for one
 * of the team's own, a way to change that and to archive it. A built-in
 * object's are shown but can't be changed.
 */
function ObjectSettings({
    object,
    onSave,
}: {
    object: ObjectHeader;
    /** Called as a save starts and ends, to keep this tab open across it. */
    onSave: () => void;
}) {
    const [name, setName] = useState(object.name);
    const [namePlural, setNamePlural] = useState(object.label);
    const [description, setDescription] = useState(object.description ?? '');
    const [icon, setIcon] = useState(object.icon ?? 'box');
    const [hue, setHue] = useState(object.hue);
    const isLocked = object.is_standard;
    const isChanged =
        name !== object.name ||
        namePlural !== object.label ||
        description !== (object.description ?? '') ||
        icon !== (object.icon ?? 'box') ||
        hue !== object.hue;

    return (
        <>
            <section>
                <SectionHeading
                    title="About"
                    description="Name in both singular (e.g., 'Invoice') and plural (e.g., 'Invoices') forms."
                />
                <Form
                    {...updateObject.form(object.key)}
                    transform={() => ({
                        name: name.trim(),
                        name_plural: namePlural.trim(),
                        description: description.trim() || null,
                        icon,
                        hue,
                    })}
                    options={{ preserveScroll: true }}
                    onStart={onSave}
                    onSuccess={onSave}
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="mb-2 flex gap-2">
                                <div>
                                    <span className={inputLabelClass}>
                                        Icon
                                    </span>
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            disabled={isLocked}
                                            aria-label="Icon and colour"
                                            className="flex size-8 items-center justify-center rounded-md border border-foreground/[0.04] bg-foreground/[0.02] transition-colors outline-none hover:bg-foreground/[0.04] focus-visible:border-primary disabled:pointer-events-none"
                                        >
                                            <ObjectGlyph
                                                icon={icon}
                                                hue={hue}
                                            />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent
                                            align="start"
                                            className="w-64 space-y-3 p-3"
                                        >
                                            <div className="flex flex-wrap gap-1">
                                                {Object.entries(
                                                    objectIcons,
                                                ).map(([key, Icon]) => (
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
                                                ))}
                                            </div>
                                            <HuePicker
                                                value={hue}
                                                onChange={setHue}
                                            />
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </div>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="object-name"
                                        className={inputLabelClass}
                                    >
                                        Singular
                                    </label>
                                    <input
                                        id="object-name"
                                        value={name}
                                        onChange={(event) =>
                                            setName(event.target.value)
                                        }
                                        maxLength={50}
                                        required
                                        disabled={isLocked}
                                        className={inputClass}
                                    />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <label
                                        htmlFor="object-name-plural"
                                        className={inputLabelClass}
                                    >
                                        Plural
                                    </label>
                                    <input
                                        id="object-name-plural"
                                        value={namePlural}
                                        onChange={(event) =>
                                            setNamePlural(event.target.value)
                                        }
                                        maxLength={50}
                                        required
                                        disabled={isLocked}
                                        className={inputClass}
                                    />
                                </div>
                            </div>
                            <textarea
                                value={description}
                                onChange={(event) =>
                                    setDescription(event.target.value)
                                }
                                maxLength={255}
                                disabled={isLocked}
                                aria-label="Description"
                                placeholder={
                                    isLocked ? undefined : 'Write a description'
                                }
                                className={cn(
                                    inputClass,
                                    'block h-[60px] resize-none py-2 placeholder:text-subtle-foreground/70',
                                )}
                            />
                            <InputError
                                message={
                                    errors.name ??
                                    errors.name_plural ??
                                    errors.description ??
                                    errors.icon ??
                                    errors.hue
                                }
                            />
                            {isLocked ? (
                                <p className="mt-2 text-xs text-subtle-foreground">
                                    Built into MomCRM, so its name and icon
                                    can&apos;t be changed.
                                </p>
                            ) : (
                                isChanged && (
                                    <div className="mt-3 flex justify-end">
                                        <SubmitButton
                                            icon={Check}
                                            processing={processing}
                                        >
                                            Save
                                        </SubmitButton>
                                    </div>
                                )
                            )}
                        </>
                    )}
                </Form>
            </section>

            {!isLocked && (
                <section>
                    <SectionHeading
                        title="Danger zone"
                        description="Archive object. It leaves the sidebar, and its records are kept until the object is deleted."
                    />
                    <button
                        type="button"
                        onClick={() =>
                            router.post(
                                archiveObject.url(object.key),
                                {},
                                // Archiving leaves for the list of objects, which has its own header.
                                { ...saveOptions, preserveState: false },
                            )
                        }
                        className={cn(quietButtonClass, 'h-6')}
                    >
                        <Archive className="size-3.5" strokeWidth={1.6} />
                        Archive
                    </button>
                </section>
            )}
        </>
    );
}

/**
 * Picks the icon of one end of a link. Until one is picked, the end shows
 * the icon of the object at the other end; picking the same icon again goes
 * back to that.
 */
function LinkIconPicker({
    value,
    fallback,
    label,
    onChange,
}: {
    value: string | null;
    /** The object whose icon stands in while none is picked. */
    fallback: CatalogObject | null;
    label: string;
    onChange: (icon: string | null) => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                type="button"
                aria-label={label}
                className="flex size-control-md shrink-0 items-center justify-center rounded-md border border-border-strong bg-card transition-colors outline-none hover:bg-accent focus-visible:border-ring"
            >
                <ObjectGlyph
                    icon={value ?? fallback?.icon ?? null}
                    hue={null}
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-64 p-3">
                <div className="flex flex-wrap gap-1">
                    {Object.entries(objectIcons).map(([key, Icon]) => (
                        <button
                            key={key}
                            type="button"
                            aria-label={key}
                            aria-pressed={value === key}
                            onClick={() => onChange(value === key ? null : key)}
                            className={cn(
                                'flex size-7 items-center justify-center rounded-md border text-muted-foreground',
                                value === key &&
                                    'border-primary bg-primary/8 text-foreground',
                            )}
                        >
                            <Icon className="size-3.5" />
                        </button>
                    ))}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/** What a link to a team member is filed under, among the objects. */
const MEMBER = 'member';

/**
 * Adds a field, or edits one. A field's type is chosen once: changing it
 * later would change what the stored values mean.
 *
 * A record link has two ends, each a field with its own name and icon: one
 * on this object and one on the object it links. It is added from either
 * end ("Belongs to" or "Has many") and edited from either, with this
 * object's end first.
 */
function FieldDialog({
    target,
    objectId,
    types,
    here,
    singular,
    catalog,
    field,
    end = 'own',
    junctionOptions = [],
    initialType = 'text',
    onClose,
}: {
    target: CustomFieldTarget;
    /** The custom object a new field is for, when the target is `record`. */
    objectId?: string | null;
    types: TypeOption[];
    /** The object whose page the dialog is opened from. */
    here: CatalogObject;
    /** What one record of this object is called, to name the other end of a new link. */
    singular?: string;
    catalog: CatalogObject[];
    field?: CustomField;
    /** Which end of the link being edited this object has. */
    end?: LinkEnd;
    /** The links this end of the link being edited could skip through to. */
    junctionOptions?: JunctionOption[];
    /** The type a new field starts as. */
    initialType?: CustomFieldType;
    onClose: () => void;
}) {
    const props = usePage().props;
    const relations = (props.relations ?? []) as Option[];
    const relationTypes = (props.relationTypes ?? []) as Option[];

    /** This object's end of a link being edited, then the other object's. */
    /** Where the link's end on this object is kept, when it is edited from there. */
    const hereAt =
        end === 'other'
            ? Math.max(
                  0,
                  field?.destinations.findIndex(
                      (destination) => destination.key === here.key,
                  ) ?? 0,
              )
            : 0;
    const ends =
        end === 'own'
            ? {
                  name: field?.name ?? '',
                  icon: field?.icon ?? null,
                  otherName: field?.inverse_name ?? '',
                  otherIcon: field?.inverse_icon ?? null,
              }
            : {
                  name: field?.destinations[hereAt]?.inverse_name ?? '',
                  icon: field?.destinations[hereAt]?.inverse_icon ?? null,
                  otherName: field?.name ?? '',
                  otherIcon: field?.icon ?? null,
              };

    const [name, setName] = useState(ends.name);
    const [icon, setIcon] = useState(ends.icon);
    /** Null until it is typed in: a new link's other end starts named after this object. */
    const [otherName, setOtherName] = useState<string | null>(
        field ? ends.otherName : null,
    );
    const [otherIcon, setOtherIcon] = useState(ends.otherIcon);
    const [type, setType] = useState<CustomFieldType>(
        field?.type ?? initialType,
    );
    const [relationType, setRelationType] = useState<RelationType>(
        end === 'own' ? 'belongs_to' : 'has_many',
    );
    const [destination, setDestination] = useState(
        field
            ? ((end === 'own'
                  ? linkedObjectKey(field)
                  : fieldObjectKey(field)) ?? MEMBER)
            : (catalog.find((object) => object.key !== here.key)?.key ??
                  MEMBER),
    );
    /** The further kinds of record the link can point at, each with its end's name and icon. */
    const [more, setMore] = useState<DraftDestination[]>(
        end === 'own'
            ? (field?.destinations.slice(1).map((destination) => ({
                  key: destination.key ?? '',
                  name: destination.inverse_name ?? '',
                  icon: destination.inverse_icon,
              })) ?? [])
            : [],
    );
    /** The link on the object in between that this end skips through to, when it is a junction. */
    const [junctionFieldId, setJunctionFieldId] = useState(
        junctionOptions.find(
            (option) => option.value === field?.junction_field_id,
        )?.value ?? null,
    );
    const [description, setDescription] = useState(field?.description ?? '');
    const [options, setOptions] = useState<DraftOption[]>(
        field?.options ?? [{ id: null, name: '', hue: null }],
    );
    const hasOptions =
        types.find((option) => option.value === type)?.has_options ?? false;

    /**
     * Says which link this end skips through to, if any. An end still named
     * after what it listed until now is renamed after what it will list.
     */
    const chooseJunction = (next: string | null) => {
        const listed = (junctionId: string | null) =>
            catalog.find(
                (object) =>
                    object.key ===
                    (junctionId === null
                        ? destination
                        : junctionOptions.find(
                              (option) => option.value === junctionId,
                          )?.object),
            )?.label;
        const renamed = listed(next);

        if (renamed !== undefined && name.trim() === listed(junctionFieldId)) {
            setName(renamed);
        }

        setJunctionFieldId(next);
    };

    const isLink = type === 'relation';
    const other = catalog.find((object) => object.key === destination) ?? null;
    const hasOtherEnd = isLink && destination !== MEMBER;
    const destinations = [
        ...catalog.map((object) => ({
            value: object.key,
            label: object.label,
        })),
        ...(relationType === 'belongs_to'
            ? [{ value: MEMBER, label: 'Team members' }]
            : []),
    ];

    /** A link that holds one record can point at more kinds of record than its first. */
    const canHaveMore = hasOtherEnd && relationType === 'belongs_to';
    const moreShown = canHaveMore ? more : [];
    /** The objects no destination of the link has taken yet. */
    const free = catalog.filter(
        (object) =>
            object.key !== destination &&
            !moreShown.some((entry) => entry.key === object.key),
    );
    const changeMore = (index: number, change: Partial<DraftDestination>) =>
        setMore(
            moreShown.map((entry, at) =>
                at === index ? { ...entry, ...change } : entry,
            ),
        );

    /** What the other end goes by until it is named. */
    const otherDefault =
        relationType === 'belongs_to' ? here.label : (singular ?? here.label);
    /** An existing link's unnamed end goes by the name of the object opposite it. */
    const otherPlaceholder = field
        ? end === 'own'
            ? here.label
            : 'Field name'
        : 'Field name';
    const otherValue = otherName ?? otherDefault;

    const isStandardKind = relations.some(
        (option) => option.value === destination,
    );

    /** A link saved from the end that is not its field, with the ends swapped back. */
    const linkValues = () =>
        end === 'own'
            ? {
                  name,
                  icon,
                  ...(hasOtherEnd
                      ? {
                            inverse_name: otherValue.trim() || null,
                            inverse_icon: otherIcon,
                        }
                      : {}),
                  ...(moreShown.length > 0
                      ? {
                            more_destinations: moreShown.map((entry) => ({
                                ...(field
                                    ? { key: entry.key }
                                    : relations.some(
                                            (option) =>
                                                option.value === entry.key,
                                        )
                                      ? { relation: entry.key }
                                      : {
                                            relation: 'record',
                                            relation_object_id: entry.key,
                                        }),
                                inverse_name: entry.name.trim() || null,
                                inverse_icon: entry.icon,
                            })),
                        }
                      : {}),
              }
            : {
                  name: otherValue,
                  icon: otherIcon,
                  ...(hereAt === 0
                      ? {
                            inverse_name: name.trim() || null,
                            inverse_icon: icon,
                        }
                      : {
                            more_destinations: [
                                {
                                    key: here.key,
                                    inverse_name: name.trim() || null,
                                    inverse_icon: icon,
                                },
                            ],
                        }),
                  ...(junctionOptions.length > 0
                      ? { junction_field_id: junctionFieldId }
                      : {}),
              };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90vh]">
                <DialogTitle>
                    {field
                        ? isLink
                            ? 'Edit link'
                            : 'Edit field'
                        : isLink
                          ? 'New link'
                          : 'New field'}
                </DialogTitle>
                <DialogDescription>
                    {isLink
                        ? field
                            ? 'Renaming either end keeps the records already linked.'
                            : 'A link is a field on both objects: one holds the linked record, the other lists the records that link back.'
                        : field
                          ? 'Renaming a field or an option keeps the values records already have.'
                          : 'The field appears on every record of this kind, empty until someone fills it in.'}
                </DialogDescription>
                <Form
                    {...(field ? update.form(field.id) : store.form())}
                    transform={() => ({
                        ...(field ? {} : { target, type }),
                        ...(!field && target === 'record'
                            ? { object_id: objectId }
                            : {}),
                        ...(!field && isLink
                            ? {
                                  relation_type: relationType,
                                  relation:
                                      destination === MEMBER || isStandardKind
                                          ? destination
                                          : 'record',
                                  ...(destination !== MEMBER && !isStandardKind
                                      ? { relation_object_id: destination }
                                      : {}),
                              }
                            : {}),
                        ...(isLink ? linkValues() : { name }),
                        description: description.trim() || null,
                        ...(hasOptions
                            ? {
                                  options: options.filter(
                                      (option) =>
                                          option.name.trim() !== '' ||
                                          option.id !== null,
                                  ),
                              }
                            : {}),
                    })}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="space-y-5"
                >
                    {({ errors, processing }) => {
                        /** Errors come back by the stored field's end, which may be the other one. */
                        const hereError =
                            hereAt === 0
                                ? errors.inverse_name
                                : (errors['more_destinations.0.inverse_name'] ??
                                  errors['more_destinations.0.key']);
                        const nameError =
                            end === 'own' ? errors.name : hereError;
                        const otherNameError =
                            end === 'own' ? errors.inverse_name : errors.name;

                        return (
                            <>
                                <DialogBody className="space-y-5">
                                    <FormField
                                        id="field-name"
                                        label={
                                            isLink
                                                ? `Field on ${here.label}`
                                                : 'Name'
                                        }
                                        error={nameError ?? errors.icon}
                                    >
                                        <div className="flex gap-2">
                                            {isLink && (
                                                <LinkIconPicker
                                                    value={icon}
                                                    fallback={other}
                                                    label={`Icon of the field on ${here.label}`}
                                                    onChange={setIcon}
                                                />
                                            )}
                                            <Input
                                                id="field-name"
                                                value={name}
                                                onChange={(event) =>
                                                    setName(event.target.value)
                                                }
                                                maxLength={50}
                                                placeholder={
                                                    isLink
                                                        ? end === 'other'
                                                            ? (other?.label ??
                                                              'Field name')
                                                            : 'Field name'
                                                        : 'Serial number'
                                                }
                                                required={end === 'own'}
                                                autoFocus
                                            />
                                        </div>
                                    </FormField>

                                    {!field && (
                                        <FormField
                                            id="field-type"
                                            label="Type"
                                            hint="This can't be changed later."
                                            error={errors.type}
                                        >
                                            <NativeSelect
                                                id="field-type"
                                                value={type}
                                                onChange={(event) =>
                                                    setType(
                                                        event.target
                                                            .value as CustomFieldType,
                                                    )
                                                }
                                            >
                                                {types.map((option) => (
                                                    <option
                                                        key={option.value}
                                                        value={option.value}
                                                    >
                                                        {option.label}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </FormField>
                                    )}

                                    {isLink && (
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <FormField
                                                id="field-relation-type"
                                                label="Relation type"
                                                error={errors.relation_type}
                                            >
                                                <NativeSelect
                                                    id="field-relation-type"
                                                    value={relationType}
                                                    disabled={
                                                        field !== undefined
                                                    }
                                                    onChange={(event) => {
                                                        const next = event
                                                            .target
                                                            .value as RelationType;

                                                        setRelationType(next);

                                                        if (
                                                            next ===
                                                                'has_many' &&
                                                            destination ===
                                                                MEMBER
                                                        ) {
                                                            setDestination(
                                                                catalog[0]
                                                                    ?.key ??
                                                                    MEMBER,
                                                            );
                                                        }
                                                    }}
                                                >
                                                    {relationTypes.map(
                                                        (option) => (
                                                            <option
                                                                key={
                                                                    option.value
                                                                }
                                                                value={
                                                                    option.value
                                                                }
                                                            >
                                                                {option.label}
                                                            </option>
                                                        ),
                                                    )}
                                                </NativeSelect>
                                            </FormField>
                                            <FormField
                                                id="field-destination"
                                                label="Object destination"
                                                error={
                                                    errors.relation ??
                                                    errors.relation_object_id
                                                }
                                            >
                                                <NativeSelect
                                                    id="field-destination"
                                                    value={destination}
                                                    disabled={
                                                        field !== undefined
                                                    }
                                                    onChange={(event) =>
                                                        setDestination(
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    {destinations.map(
                                                        (option) => (
                                                            <option
                                                                key={
                                                                    option.value
                                                                }
                                                                value={
                                                                    option.value
                                                                }
                                                            >
                                                                {option.label}
                                                            </option>
                                                        ),
                                                    )}
                                                </NativeSelect>
                                            </FormField>
                                        </div>
                                    )}

                                    {hasOtherEnd && other && (
                                        <FormField
                                            id="field-other-name"
                                            label={`Field on ${other.label}`}
                                            hint={
                                                relationType === 'belongs_to'
                                                    ? `Lists the ${here.label.toLowerCase()} that link to each record there.`
                                                    : singular
                                                      ? `The ${singular.toLowerCase()} each record there belongs to.`
                                                      : undefined
                                            }
                                            error={
                                                otherNameError ??
                                                errors.inverse_icon
                                            }
                                        >
                                            <div className="flex gap-2">
                                                <LinkIconPicker
                                                    value={otherIcon}
                                                    fallback={here}
                                                    label={`Icon of the field on ${other.label}`}
                                                    onChange={setOtherIcon}
                                                />
                                                <Input
                                                    id="field-other-name"
                                                    value={otherValue}
                                                    onChange={(event) =>
                                                        setOtherName(
                                                            event.target.value,
                                                        )
                                                    }
                                                    maxLength={50}
                                                    placeholder={
                                                        otherPlaceholder
                                                    }
                                                    required={
                                                        relationType ===
                                                        'has_many'
                                                    }
                                                />
                                            </div>
                                        </FormField>
                                    )}

                                    {moreShown.map((entry, index) => {
                                        const kind = catalog.find(
                                            (object) =>
                                                object.key === entry.key,
                                        );
                                        const errorAt = (part: string) =>
                                            errors[
                                                `more_destinations.${index}.${part}`
                                            ];

                                        return (
                                            <div
                                                key={entry.key}
                                                className="space-y-3 rounded-lg border p-3"
                                            >
                                                {!field && (
                                                    <FormField
                                                        id={`field-more-${index}`}
                                                        label="Also links to"
                                                        error={
                                                            errorAt(
                                                                'relation',
                                                            ) ??
                                                            errorAt(
                                                                'relation_object_id',
                                                            )
                                                        }
                                                    >
                                                        <div className="flex gap-2">
                                                            <NativeSelect
                                                                id={`field-more-${index}`}
                                                                value={
                                                                    entry.key
                                                                }
                                                                onChange={(
                                                                    event,
                                                                ) =>
                                                                    changeMore(
                                                                        index,
                                                                        {
                                                                            key: event
                                                                                .target
                                                                                .value,
                                                                        },
                                                                    )
                                                                }
                                                            >
                                                                {catalog
                                                                    .filter(
                                                                        (
                                                                            object,
                                                                        ) =>
                                                                            object.key ===
                                                                                entry.key ||
                                                                            free.includes(
                                                                                object,
                                                                            ),
                                                                    )
                                                                    .map(
                                                                        (
                                                                            object,
                                                                        ) => (
                                                                            <option
                                                                                key={
                                                                                    object.key
                                                                                }
                                                                                value={
                                                                                    object.key
                                                                                }
                                                                            >
                                                                                {
                                                                                    object.label
                                                                                }
                                                                            </option>
                                                                        ),
                                                                    )}
                                                            </NativeSelect>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="icon"
                                                                aria-label={`Stop linking to ${kind?.label ?? 'this object'}`}
                                                                onClick={() =>
                                                                    setMore(
                                                                        moreShown.filter(
                                                                            (
                                                                                _,
                                                                                at,
                                                                            ) =>
                                                                                at !==
                                                                                index,
                                                                        ),
                                                                    )
                                                                }
                                                            >
                                                                <X />
                                                            </Button>
                                                        </div>
                                                    </FormField>
                                                )}
                                                <FormField
                                                    id={`field-more-name-${index}`}
                                                    label={`Field on ${kind?.label ?? 'an archived object'}`}
                                                    error={
                                                        errorAt(
                                                            'inverse_name',
                                                        ) ??
                                                        errorAt(
                                                            'inverse_icon',
                                                        ) ??
                                                        errorAt('key')
                                                    }
                                                >
                                                    <div className="flex gap-2">
                                                        <LinkIconPicker
                                                            value={entry.icon}
                                                            fallback={here}
                                                            label={`Icon of the field on ${kind?.label ?? 'an archived object'}`}
                                                            onChange={(next) =>
                                                                changeMore(
                                                                    index,
                                                                    {
                                                                        icon: next,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                        <Input
                                                            id={`field-more-name-${index}`}
                                                            value={entry.name}
                                                            onChange={(event) =>
                                                                changeMore(
                                                                    index,
                                                                    {
                                                                        name: event
                                                                            .target
                                                                            .value,
                                                                    },
                                                                )
                                                            }
                                                            maxLength={50}
                                                            placeholder={
                                                                here.label
                                                            }
                                                        />
                                                    </div>
                                                </FormField>
                                            </div>
                                        );
                                    })}

                                    {!field &&
                                        canHaveMore &&
                                        free.length > 0 && (
                                            <div className="space-y-1">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setMore([
                                                            ...moreShown,
                                                            {
                                                                key:
                                                                    free[0]
                                                                        ?.key ??
                                                                    '',
                                                                name: here.label,
                                                                icon: null,
                                                            },
                                                        ])
                                                    }
                                                >
                                                    <Plus />
                                                    Add another destination
                                                </Button>
                                                <InputError
                                                    message={
                                                        errors.more_destinations
                                                    }
                                                />
                                            </div>
                                        )}

                                    {end === 'other' &&
                                        other &&
                                        junctionOptions.length > 0 && (
                                            <div className="space-y-3 rounded-lg border p-3">
                                                <div className="flex items-start gap-2.5">
                                                    <Checkbox
                                                        id="field-junction"
                                                        checked={
                                                            junctionFieldId !==
                                                            null
                                                        }
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            chooseJunction(
                                                                checked === true
                                                                    ? (junctionOptions[0]
                                                                          ?.value ??
                                                                          null)
                                                                    : null,
                                                            )
                                                        }
                                                        className="mt-0.5"
                                                    />
                                                    <div className="grid gap-0.5">
                                                        <Label
                                                            htmlFor="field-junction"
                                                            className="text-sm font-medium"
                                                        >
                                                            {other.label} is a
                                                            junction object
                                                        </Label>
                                                        <p className="text-sm text-muted-foreground">
                                                            Makes a many-to-many
                                                            link: each record
                                                            here lists what its{' '}
                                                            {other.label.toLowerCase()}{' '}
                                                            link on to, in place
                                                            of the{' '}
                                                            {other.label.toLowerCase()}{' '}
                                                            themselves.
                                                        </p>
                                                    </div>
                                                </div>
                                                {junctionFieldId !== null && (
                                                    <FormField
                                                        id="field-junction-target"
                                                        label={`Target link on ${other.label}`}
                                                        error={
                                                            errors.junction_field_id
                                                        }
                                                    >
                                                        <NativeSelect
                                                            id="field-junction-target"
                                                            value={
                                                                junctionFieldId
                                                            }
                                                            onChange={(event) =>
                                                                chooseJunction(
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        >
                                                            {junctionOptions.map(
                                                                (option) => (
                                                                    <option
                                                                        key={
                                                                            option.value
                                                                        }
                                                                        value={
                                                                            option.value
                                                                        }
                                                                    >
                                                                        {
                                                                            option.label
                                                                        }
                                                                    </option>
                                                                ),
                                                            )}
                                                        </NativeSelect>
                                                    </FormField>
                                                )}
                                            </div>
                                        )}

                                    {hasOptions && (
                                        <OptionsEditor
                                            options={options}
                                            onChange={setOptions}
                                            errors={errors}
                                        />
                                    )}

                                    <FormField
                                        id="field-description"
                                        label="Hint"
                                        hint="Optional. Shown under the field, to say what belongs in it."
                                        error={errors.description}
                                    >
                                        <Input
                                            id="field-description"
                                            value={description}
                                            onChange={(event) =>
                                                setDescription(
                                                    event.target.value,
                                                )
                                            }
                                            maxLength={255}
                                        />
                                    </FormField>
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
                                        icon={field ? Check : Plus}
                                        processing={processing}
                                    >
                                        {field
                                            ? 'Save'
                                            : isLink
                                              ? 'Add link'
                                              : 'Add field'}
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        );
                    }}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * The options of a select, in the order they are offered.
 */
function OptionsEditor({
    options,
    onChange,
    errors,
}: {
    options: DraftOption[];
    onChange: (options: DraftOption[]) => void;
    errors: Record<string, string>;
}) {
    const change = (index: number, changes: Partial<DraftOption>) =>
        onChange(
            options.map((option, position) =>
                position === index ? { ...option, ...changes } : option,
            ),
        );

    const move = (index: number, direction: -1 | 1) => {
        const next = [...options];
        [next[index], next[index + direction]] = [
            next[index + direction],
            next[index],
        ];
        onChange(next);
    };

    return (
        <div className="grid gap-1.5">
            <span className="text-sm font-medium">Options</span>
            <ul className="divide-y rounded-md border">
                {options.map((option, index) => (
                    <li
                        key={option.id ?? `new-${index}`}
                        className="flex h-10 items-center gap-1 px-2"
                    >
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                type="button"
                                aria-label={`Colour of option ${index + 1}`}
                                className="flex size-6 shrink-0 items-center justify-center rounded-md hover:bg-accent"
                            >
                                <span
                                    className="size-2.5 rounded-full hue-dot"
                                    style={hueStyle(option.hue)}
                                />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="start"
                                className="w-auto p-1.5"
                            >
                                <div className="grid grid-cols-5 gap-1">
                                    {HUE_CHOICES.map((hue) => (
                                        <DropdownMenuItem
                                            key={hue ?? 'grey'}
                                            aria-label={hueLabel(hue)}
                                            onSelect={() =>
                                                change(index, { hue })
                                            }
                                            className="justify-center p-1.5"
                                        >
                                            <span
                                                className={cn(
                                                    'size-4 rounded-full hue-dot',
                                                    hue === option.hue &&
                                                        'ring-2 ring-ring ring-offset-2 ring-offset-popover',
                                                )}
                                                style={hueStyle(hue)}
                                            />
                                        </DropdownMenuItem>
                                    ))}
                                </div>
                            </DropdownMenuContent>
                        </DropdownMenu>
                        <input
                            value={option.name}
                            onChange={(event) =>
                                change(index, { name: event.target.value })
                            }
                            aria-label={`Option ${index + 1}`}
                            placeholder="Option name"
                            maxLength={50}
                            aria-invalid={
                                errors[`options.${index}.name`]
                                    ? true
                                    : undefined
                            }
                            className="h-8 min-w-0 flex-1 rounded-md border border-transparent bg-transparent px-2 text-sm hover:border-border focus:border-ring focus:outline-none aria-invalid:border-destructive"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label={`Move option ${index + 1} up`}
                            disabled={index === 0}
                            onClick={() => move(index, -1)}
                        >
                            <ArrowUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label={`Move option ${index + 1} down`}
                            disabled={index === options.length - 1}
                            onClick={() => move(index, 1)}
                        >
                            <ArrowDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label={`Remove option ${index + 1}`}
                            disabled={options.length === 1}
                            onClick={() =>
                                onChange(
                                    options.filter(
                                        (_, position) => position !== index,
                                    ),
                                )
                            }
                        >
                            <X />
                        </Button>
                    </li>
                ))}
            </ul>
            <div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() =>
                        onChange([
                            ...options,
                            { id: null, name: '', hue: null },
                        ])
                    }
                >
                    <Plus />
                    Add option
                </Button>
            </div>
            <InputError
                message={
                    errors.options ??
                    Object.entries(errors).find(([key]) =>
                        key.startsWith('options.'),
                    )?.[1]
                }
            />
        </div>
    );
}
