import {
    ArrowDown,
    ArrowUp,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Eye,
    EyeOff,
    GripVertical,
    LayoutList,
    Plus,
    Search,
    Table2,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps, ReactNode } from 'react';
import type { DataTableSort } from '@/components/data-table';
import { RecordFilterChoices } from '@/components/record-table/record-table';
import type {
    RecordField,
    RecordFilter,
} from '@/components/record-table/record-table';
import SearchInput from '@/components/search-input';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuSeparator,
    DropdownMenuSub,
    DropdownMenuSubContent,
    DropdownMenuSubTrigger,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { RecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { cn } from '@/lib/utils';

/**
 * One way a page can show its records, such as its table or a board.
 */
export type RecordView = {
    value: string;
    label: string;
    icon: LucideIcon;
    /** A board has no sort or columns of its own: those belong to the table. */
    kind: 'table' | 'board';
};

/**
 * The bar above a record table: what the view shows and how many records,
 * then search, Filter, Sort and Options, with the page's own actions last.
 * A second bar lists the sort and filters in use, each of which can be
 * changed or dropped there. The sort, the filters and the search live in the
 * URL; the columns are this browser's preference. A page with more than one
 * view picks it from the title; a board keeps the search and filters but
 * not the table's sort or columns.
 */
export default function RecordViewBar({
    title,
    views,
    count,
    search,
    filters,
    sort,
    fields,
    identifierColumn,
    prefs,
    onReset,
    options,
    actions,
}: {
    title: string;
    /** The views to pick from, when the page has more than its table. */
    views?: {
        value: string;
        options: RecordView[];
        onChange: (value: string) => void;
    };
    /** How many records match, across every page. */
    count: number;
    search: { value: string | null; placeholder: string; only: string[] };
    filters: RecordFilter[];
    sort: {
        value: DataTableSort;
        /** The order the list is in when nothing else is picked. */
        initial: DataTableSort;
        onChange: (sort: DataTableSort) => void;
    };
    /** Every column of the table, shown or not. */
    fields: RecordField[];
    identifierColumn: string;
    prefs: RecordTablePrefs;
    /** Clears the search, the filters and the sort. */
    onReset: () => void;
    /** More items for the Options menu. */
    options?: ReactNode;
    actions?: ReactNode;
}) {
    const [isSearching, setIsSearching] = useState(search.value !== null);
    const activeFilters = filters.filter((filter) => filter.value !== null);
    const unusedFilters = filters.filter((filter) => filter.value === null);
    const sortField = fields.find((field) => field.id === sort.value.column);
    const view = views?.options.find((option) => option.value === views.value);
    const isBoard = view?.kind === 'board';
    const isSorted =
        !isBoard &&
        (sort.value.column !== sort.initial.column ||
            sort.value.direction !== sort.initial.direction);
    const heading = (
        <>
            {view ? (
                <view.icon className="size-3.5 text-subtle-foreground" />
            ) : (
                <Table2 className="size-3.5 text-subtle-foreground" />
            )}
            {view?.label ?? title}
            <span className="font-normal text-subtle-foreground tabular-nums">
                · {count}
            </span>
        </>
    );

    return (
        <div>
            <div className="flex min-h-10 flex-wrap items-center gap-0.5 border-b px-2 py-1.5 md:px-3">
                {views ? (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <BarButton className="gap-1.5 px-1 font-medium">
                                {heading}
                                <ChevronDown className="size-3 text-subtle-foreground" />
                            </BarButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="start" className="w-48">
                            <DropdownMenuRadioGroup
                                value={views.value}
                                onValueChange={views.onChange}
                            >
                                {views.options.map((option) => (
                                    <DropdownMenuRadioItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        <option.icon />
                                        {option.label}
                                    </DropdownMenuRadioItem>
                                ))}
                            </DropdownMenuRadioGroup>
                        </DropdownMenuContent>
                    </DropdownMenu>
                ) : (
                    <span className="inline-flex h-6 items-center gap-1.5 px-1 text-[13px] font-medium text-soft-foreground">
                        {heading}
                    </span>
                )}

                <span className="flex-1" />

                {isSearching ? (
                    <SearchInput
                        value={search.value}
                        placeholder={search.placeholder}
                        only={search.only}
                        size="sm"
                        autoFocus={search.value === null}
                    />
                ) : (
                    <BarButton onClick={() => setIsSearching(true)}>
                        <Search className="size-3.5" />
                        Search
                    </BarButton>
                )}

                {filters.length > 0 && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <BarButton>Filter</BarButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-52">
                            <FilterFields filters={filters} />
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}

                {!isBoard && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <BarButton>Sort</BarButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="end"
                            className="max-h-[min(28rem,var(--radix-dropdown-menu-content-available-height))] w-52 overflow-y-auto"
                        >
                            <div className="grid grid-cols-2 gap-1 p-1">
                                {(['asc', 'desc'] as const).map((direction) => (
                                    <button
                                        key={direction}
                                        type="button"
                                        onClick={() =>
                                            sort.onChange({
                                                ...sort.value,
                                                direction,
                                            })
                                        }
                                        className={cn(
                                            'inline-flex h-[26px] items-center justify-center gap-1 rounded-md border text-xs',
                                            sort.value.direction === direction
                                                ? 'bg-card text-foreground shadow-xs'
                                                : 'border-transparent text-muted-foreground hover:text-foreground',
                                        )}
                                    >
                                        {direction === 'asc' ? (
                                            <ArrowUp className="size-3" />
                                        ) : (
                                            <ArrowDown className="size-3" />
                                        )}
                                        {direction === 'asc'
                                            ? 'Ascending'
                                            : 'Descending'}
                                    </button>
                                ))}
                            </div>
                            <DropdownMenuSeparator />
                            <DropdownMenuRadioGroup
                                value={sort.value.column}
                                onValueChange={(column) =>
                                    sort.onChange({ ...sort.value, column })
                                }
                            >
                                {fields
                                    .filter((field) => field.isSortable)
                                    .map((field) => (
                                        <DropdownMenuRadioItem
                                            key={field.id}
                                            value={field.id}
                                        >
                                            <field.icon />
                                            <span className="truncate">
                                                {field.label}
                                            </span>
                                        </DropdownMenuRadioItem>
                                    ))}
                            </DropdownMenuRadioGroup>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}

                {(!isBoard || options) && (
                    <OptionsMenu
                        fields={fields}
                        identifierColumn={identifierColumn}
                        prefs={prefs}
                        showsFields={!isBoard}
                    >
                        {options}
                    </OptionsMenu>
                )}

                {actions && (
                    <span className="ml-1.5 flex items-center gap-1.5">
                        {actions}
                    </span>
                )}
            </div>

            {(isSorted || activeFilters.length > 0) && (
                <div className="flex flex-wrap items-center gap-1 border-b px-2 py-1.5 md:px-3">
                    {isSorted && (
                        <Chip
                            label={`Stop sorting by ${sortField?.label ?? 'this'}`}
                            onRemove={() => sort.onChange(sort.initial)}
                        >
                            <button
                                type="button"
                                onClick={() =>
                                    sort.onChange({
                                        ...sort.value,
                                        direction:
                                            sort.value.direction === 'asc'
                                                ? 'desc'
                                                : 'asc',
                                    })
                                }
                                className="flex h-full items-center gap-1 outline-none"
                            >
                                {sort.value.direction === 'asc' ? (
                                    <ArrowUp className="size-3.5" />
                                ) : (
                                    <ArrowDown className="size-3.5" />
                                )}
                                {sortField?.label ?? sort.value.column}
                            </button>
                        </Chip>
                    )}
                    {activeFilters.map((filter) => (
                        <Chip
                            key={filter.key}
                            label={`Remove the ${filter.label.toLowerCase()} filter`}
                            onRemove={() => filter.onChange(null)}
                        >
                            <DropdownMenu>
                                <DropdownMenuTrigger className="flex h-full min-w-0 items-center gap-1 outline-none">
                                    <filter.icon className="size-3.5 shrink-0" />
                                    <span className="font-medium">
                                        {filter.label}:
                                    </span>
                                    <span className="max-w-48 truncate">
                                        {filter.choices.find(
                                            (choice) =>
                                                choice.value === filter.value,
                                        )?.label ?? filter.value}
                                    </span>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="start"
                                    className="max-h-72 w-52 overflow-y-auto"
                                >
                                    <RecordFilterChoices filter={filter} />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        </Chip>
                    ))}
                    {unusedFilters.length > 0 && (
                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <BarButton className="text-subtle-foreground">
                                    <Plus className="size-3.5" />
                                    Add filter
                                </BarButton>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="start" className="w-52">
                                <FilterFields filters={unusedFilters} />
                            </DropdownMenuContent>
                        </DropdownMenu>
                    )}
                    <BarButton
                        onClick={() => {
                            setIsSearching(false);
                            onReset();
                        }}
                        className="ml-auto text-subtle-foreground"
                    >
                        Reset
                    </BarButton>
                </div>
            )}
        </div>
    );
}

/**
 * A quiet text button in the view bar.
 */
function BarButton({
    className,
    children,
    ...props
}: ComponentProps<'button'>) {
    return (
        <button
            type="button"
            className={cn(
                'inline-flex h-6 items-center gap-1.5 rounded-md px-2 text-[13px] whitespace-nowrap text-soft-foreground transition-colors outline-none hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring data-[state=open]:bg-accent data-[state=open]:text-foreground',
                className,
            )}
            {...props}
        >
            {children}
        </button>
    );
}

/**
 * A sort or filter in use: what it is, and a cross that drops it.
 */
function Chip({
    label,
    onRemove,
    children,
}: {
    /** What the cross does, for screen readers. */
    label: string;
    onRemove: () => void;
    children: ReactNode;
}) {
    return (
        <span className="inline-flex h-6 items-center gap-1 rounded-[5px] bg-primary/10 pr-1 pl-2 text-[13px] text-primary">
            {children}
            <button
                type="button"
                aria-label={label}
                onClick={onRemove}
                className="flex size-[18px] items-center justify-center rounded hover:bg-primary/15"
            >
                <X className="size-3" />
            </button>
        </span>
    );
}

/**
 * The fields the list can be filtered by, each opening its values.
 */
function FilterFields({ filters }: { filters: RecordFilter[] }) {
    return filters.map((filter) => (
        <DropdownMenuSub key={filter.key}>
            <DropdownMenuSubTrigger>
                <filter.icon />
                <span className="truncate">{filter.label}</span>
            </DropdownMenuSubTrigger>
            <DropdownMenuSubContent className="max-h-72 w-52 overflow-y-auto">
                <RecordFilterChoices filter={filter} />
            </DropdownMenuSubContent>
        </DropdownMenuSub>
    ));
}

type OptionsPage = 'root' | 'fields' | 'hidden';

/**
 * The Options menu: the table's fields, to reorder by dragging, hide and
 * show, then whatever the page adds.
 */
function OptionsMenu({
    fields,
    identifierColumn,
    prefs,
    showsFields,
    children,
}: {
    fields: RecordField[];
    identifierColumn: string;
    prefs: RecordTablePrefs;
    /** Whether the menu offers the table's columns. */
    showsFields: boolean;
    children?: ReactNode;
}) {
    const [page, setPage] = useState<OptionsPage>('root');
    const [draggedId, setDraggedId] = useState<string | null>(null);
    const identifier = fields.find((field) => field.id === identifierColumn);
    const shown = prefs.shown.flatMap(
        (id) =>
            fields.find(
                (field) => field.id === id && id !== identifierColumn,
            ) ?? [],
    );
    const hidden = fields.filter(
        (field) => field.id !== identifierColumn && !shown.includes(field),
    );
    const stay = (event: Event) => event.preventDefault();

    return (
        <DropdownMenu onOpenChange={(isOpen) => isOpen && setPage('root')}>
            <DropdownMenuTrigger asChild>
                <BarButton>Options</BarButton>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                {page === 'root' && (
                    <>
                        {showsFields && (
                            <DropdownMenuItem
                                onSelect={(event) => {
                                    stay(event);
                                    setPage('fields');
                                }}
                            >
                                <LayoutList />
                                Fields
                                <span className="ml-auto text-xs text-subtle-foreground">
                                    {shown.length + 1} shown
                                </span>
                                <ChevronRight className="size-3.5!" />
                            </DropdownMenuItem>
                        )}
                        {children && (
                            <>
                                {showsFields && <DropdownMenuSeparator />}
                                {children}
                            </>
                        )}
                    </>
                )}

                {page === 'fields' && (
                    <>
                        <PageTitle onBack={() => setPage('root')}>
                            Fields
                        </PageTitle>
                        <div className="max-h-80 overflow-y-auto">
                            {identifier && (
                                <FieldRow field={identifier} isLocked />
                            )}
                            {shown.map((field) => (
                                <FieldRow
                                    key={field.id}
                                    field={field}
                                    action="Hide"
                                    actionIcon={EyeOff}
                                    onAction={() => prefs.hide(field.id)}
                                    isDragged={draggedId === field.id}
                                    onDragStart={() => setDraggedId(field.id)}
                                    onDragEnter={() =>
                                        draggedId &&
                                        prefs.moveTo(draggedId, field.id)
                                    }
                                    onDragEnd={() => setDraggedId(null)}
                                />
                            ))}
                        </div>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            onSelect={(event) => {
                                stay(event);
                                setPage('hidden');
                            }}
                        >
                            <EyeOff />
                            Hidden fields
                            <span className="ml-auto text-xs text-subtle-foreground">
                                {hidden.length}
                            </span>
                            <ChevronRight className="size-3.5!" />
                        </DropdownMenuItem>
                    </>
                )}

                {page === 'hidden' && (
                    <>
                        <PageTitle onBack={() => setPage('fields')}>
                            Hidden fields
                        </PageTitle>
                        <div className="max-h-80 overflow-y-auto">
                            {hidden.length === 0 && (
                                <p className="px-2 py-1.5 text-xs text-muted-foreground">
                                    Every field is shown.
                                </p>
                            )}
                            {hidden.map((field) => (
                                <FieldRow
                                    key={field.id}
                                    field={field}
                                    action="Show"
                                    actionIcon={Eye}
                                    onAction={() => prefs.show(field.id)}
                                />
                            ))}
                        </div>
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function PageTitle({
    onBack,
    children,
}: {
    onBack: () => void;
    children: ReactNode;
}) {
    return (
        <>
            <DropdownMenuItem
                onSelect={(event) => {
                    event.preventDefault();
                    onBack();
                }}
                className="font-medium"
            >
                <ChevronLeft />
                {children}
            </DropdownMenuItem>
            <DropdownMenuSeparator />
        </>
    );
}

/**
 * One field in the Options menu. Picking it hides or shows it; a shown field
 * can also be dragged to another place.
 */
function FieldRow({
    field,
    isLocked = false,
    action,
    actionIcon: ActionIcon,
    onAction,
    isDragged = false,
    onDragStart,
    onDragEnter,
    onDragEnd,
}: {
    field: RecordField;
    /** The first column: it can't be hidden or moved. */
    isLocked?: boolean;
    action?: string;
    actionIcon?: LucideIcon;
    onAction?: () => void;
    isDragged?: boolean;
    onDragStart?: () => void;
    onDragEnter?: () => void;
    onDragEnd?: () => void;
}) {
    return (
        <DropdownMenuItem
            disabled={isLocked}
            draggable={onDragStart !== undefined}
            onDragStart={(event) => {
                event.dataTransfer.effectAllowed = 'move';
                onDragStart?.();
            }}
            onDragEnter={onDragEnter}
            onDragOver={(event) => event.preventDefault()}
            onDragEnd={onDragEnd}
            onSelect={(event) => {
                event.preventDefault();
                onAction?.();
            }}
            aria-label={action ? `${action} ${field.label}` : undefined}
            className={cn('group/field', isDragged && 'opacity-40')}
        >
            <GripVertical
                className={cn(
                    'size-3.5! text-subtle-foreground',
                    onDragStart ? 'cursor-grab' : 'invisible',
                )}
            />
            <field.icon />
            <span className="truncate">{field.label}</span>
            {ActionIcon && (
                <ActionIcon className="ml-auto size-3.5! opacity-0 group-focus/field:opacity-100" />
            )}
        </DropdownMenuItem>
    );
}
