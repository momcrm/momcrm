import { Link } from '@inertiajs/react';
import {
    columnResizingFeature,
    columnSizingFeature,
    createColumnHelper,
    rowSortingFeature,
    tableFeatures,
    useTable,
} from '@tanstack/react-table';
import type {
    CellData,
    ColumnDef,
    ColumnSizingState,
    RowData,
    TableFeatures,
    Updater,
} from '@tanstack/react-table';
import {
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUp,
    ArrowUpRight,
    ChevronLeft,
    ChevronRight,
    EyeOff,
    ListFilter,
    Pencil,
    Plus,
    Settings,
    Type,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { CSSProperties, ReactNode } from 'react';
import type { DataTableSort } from '@/components/data-table';
import { RecordCalculationCell } from '@/components/record-table/record-calculations';
import type {
    RecordCalculationValues,
    RecordColumnKind,
} from '@/components/record-table/record-calculations';
import type {
    RecordCellClose,
    RecordCellEditorContext,
} from '@/components/record-table/record-editors';
import { SelectCheckbox } from '@/components/tickets/ticket-bulk';
import type { TicketSelection } from '@/components/tickets/ticket-bulk';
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
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

declare module '@tanstack/react-table' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars
    interface ColumnMeta<
        in out TFeatures extends TableFeatures,
        in out TData extends RowData,
        TValue extends CellData = CellData,
    > {
        /** The glyph beside a record table column's name. */
        icon?: LucideIcon;
        /** Which side a record table column's values sit on. */
        align?: 'left' | 'right';
        /**
         * What edits one of a record table column's cells in place. It is laid
         * over the cell, saves the change itself and then closes.
         */
        editor?: (context: RecordCellEditorContext<TData>) => ReactNode;
        /**
         * What a record table column holds, when its footer can show a figure
         * worked out over it (a count, a sum, the earliest date).
         */
        calculate?: RecordColumnKind;
    }
}

/**
 * The features every record table registers. Sorting is manual: the server
 * sorts and the table only shows and changes the sort.
 */
export const recordTableFeatures = tableFeatures({
    rowSortingFeature,
    columnSizingFeature,
    columnResizingFeature,
});

export type RecordTableFeatures = typeof recordTableFeatures;

export type RecordTableColumn<TRow extends RowData> = ColumnDef<
    RecordTableFeatures,
    TRow,
    // eslint-disable-next-line @typescript-eslint/no-explicit-any
    any
>;

/**
 * A typed column helper for a record table's rows. Give every column an `id`,
 * its name as a plain `header`, a starting `size` and a `meta.icon`.
 */
export function recordTableColumns<TRow extends RowData>() {
    return createColumnHelper<RecordTableFeatures, TRow>();
}

/**
 * A column as the menus around a record table list it.
 */
export type RecordField = {
    id: string;
    label: string;
    icon: LucideIcon;
    isSortable: boolean;
};

/**
 * The columns as fields, for the menus that sort, show and hide them.
 */
export function recordFields<TRow extends RowData>(
    columns: RecordTableColumn<TRow>[],
): RecordField[] {
    return columns.map((column) => ({
        id: column.id ?? '',
        label: typeof column.header === 'string' ? column.header : '',
        icon: column.meta?.icon ?? Type,
        isSortable: column.enableSorting === true,
    }));
}

/**
 * A filter the list can be narrowed by: one value picked from a short list.
 * `key` is the column the filter belongs to, when it has one.
 */
export type RecordFilter = {
    key: string;
    label: string;
    icon: LucideIcon;
    /** What the filter is set to, or null for any. */
    value: string | null;
    choices: { value: string; label: string; hue?: number | null }[];
    onChange: (value: string | null) => void;
};

const ANY = '__any__';

/**
 * The menu items that set a filter: any, then each value.
 */
export function RecordFilterChoices({ filter }: { filter: RecordFilter }) {
    return (
        <DropdownMenuRadioGroup
            value={filter.value ?? ANY}
            onValueChange={(next) =>
                filter.onChange(next === ANY ? null : next)
            }
        >
            <DropdownMenuRadioItem value={ANY}>Any</DropdownMenuRadioItem>
            {filter.choices.length > 0 && <DropdownMenuSeparator />}
            {filter.choices.map((choice) => (
                <DropdownMenuRadioItem key={choice.value} value={choice.value}>
                    {choice.hue !== undefined && (
                        <span
                            aria-hidden
                            className="size-2 rounded-[3px] hue-dot"
                            style={hueStyle(choice.hue)}
                        />
                    )}
                    {choice.label}
                </DropdownMenuRadioItem>
            ))}
        </DropdownMenuRadioGroup>
    );
}

const defaultColumn = {
    enableSorting: false,
    size: 150,
    minSize: 64,
    maxSize: 640,
};

const SELECT_WIDTH = 36;

const headCell =
    'sticky top-0 z-[3] h-[33px] border-b border-divider bg-background p-0 text-left text-[13px] font-medium whitespace-nowrap text-subtle-foreground select-none';
const bodyCell =
    'h-[33px] overflow-hidden border-b border-divider p-0 whitespace-nowrap';
const footCell =
    'sticky bottom-0 z-[3] h-[33px] border-t border-divider bg-background p-0 text-left text-[13px] whitespace-nowrap text-subtle-foreground';
const cellOutline =
    'rounded-[4px] hover:inset-ring hover:inset-ring-border-strong';
const cellButton =
    'flex size-6 items-center justify-center rounded-md border bg-background text-soft-foreground shadow-xs outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring';

/**
 * A record list as a spreadsheet-like table on TanStack Table: ruled 32px
 * rows, a first column that stays put and names the record, and columns the
 * viewer can resize, move, hide and add from each header's menu. Cells are
 * edited in place where their column has an `editor` and `canEdit` lets the
 * viewer; the first column's cell also has a button that opens the record
 * through `onOpen`, which a click on the cell does when it can't be edited.
 * The sort and the filters live with the page, which reloads the data when
 * they change.
 */
export default function RecordTable<TRow extends RowData>({
    columns,
    data,
    getRowId,
    identifierColumn,
    prefs,
    sort,
    onSortChange,
    filters = [],
    selection,
    rowLabel,
    onOpen,
    canEdit,
    onAdd,
    addLabel = 'Add new',
    customizeHref,
    empty,
    total,
    calculationValues = {},
    className,
}: {
    /** Every column the table can show; `prefs` picks which and in what order. */
    columns: RecordTableColumn<TRow>[];
    data: TRow[];
    getRowId: (row: TRow) => string;
    /** The column that names the record: always first, never hidden. */
    identifierColumn: string;
    prefs: RecordTablePrefs;
    sort?: DataTableSort;
    onSortChange?: (sort: DataTableSort) => void;
    /** Filters a column's header menu offers, matched on `key`. */
    filters?: RecordFilter[];
    /** Adds a checkbox column for picking rows for a bulk change. */
    selection?: TicketSelection;
    /** What a row is called, for its checkbox. */
    rowLabel?: (row: TRow) => string;
    /** Opens a record, from its cell in the first column. */
    onOpen?: (row: TRow) => void;
    /** Whether the viewer may change a row's cells in place. */
    canEdit?: (row: TRow) => boolean;
    /** Adds a last row that starts a new record. */
    onAdd?: () => void;
    addLabel?: string;
    /** Where the team manages the fields behind the columns. */
    customizeHref?: string;
    /** What the body says when there are no rows. */
    empty?: ReactNode;
    /**
     * How many records match across every page. Given, the table ends in a
     * footer with, under each column, the figure picked for it in `prefs`
     * ("Count all" from this, the rest as `calculationValues` holds them).
     */
    total?: number;
    calculationValues?: RecordCalculationValues;
    className?: string;
}) {
    const container = useRef<HTMLDivElement>(null);
    const [editing, setEditing] = useState<{
        rowId: string;
        columnId: string;
    } | null>(null);
    const fields = useMemo(() => recordFields(columns), [columns]);
    const shownIds = useMemo(
        () =>
            prefs.shown.filter(
                (id) =>
                    id !== identifierColumn &&
                    columns.some((column) => column.id === id),
            ),
        [prefs.shown, columns, identifierColumn],
    );
    const visibleColumns = useMemo(
        () =>
            [identifierColumn, ...shownIds].flatMap(
                (id) => columns.find((column) => column.id === id) ?? [],
            ),
        [columns, identifierColumn, shownIds],
    );
    const hiddenFields = fields.filter(
        (field) =>
            field.id !== identifierColumn && !shownIds.includes(field.id),
    );

    const table = useTable({
        features: recordTableFeatures,
        columns: visibleColumns,
        data,
        defaultColumn,
        getRowId: (row) => getRowId(row),
        manualSorting: true,
        columnResizeMode: 'onChange',
        state: { columnSizing: prefs.sizes },
        onColumnSizingChange: (updater: Updater<ColumnSizingState>) =>
            prefs.setSizes(
                typeof updater === 'function' ? updater(prefs.sizes) : updater,
            ),
    });

    const headers = table.getHeaderGroups()[0]?.headers ?? [];
    const rows = table.getRowModel().rows;
    const rowIds = rows.map((row) => row.id);
    const pickedCount = rowIds.filter((id) => selection?.isSelected(id)).length;
    const stickyLeft = selection ? SELECT_WIDTH : 0;
    const columnsWidth = headers.reduce(
        (total, header) => total + header.getSize(),
        stickyLeft,
    );

    return (
        <div ref={container} className={cn('overflow-auto', className)}>
            <table
                className="w-full table-fixed border-separate border-spacing-0 text-[13px]"
                style={
                    {
                        minWidth: columnsWidth + 48,
                        '--sticky-left': `${stickyLeft}px`,
                    } as CSSProperties
                }
            >
                <colgroup>
                    {selection && <col style={{ width: SELECT_WIDTH }} />}
                    {headers.map((header) => (
                        <col
                            key={header.id}
                            style={{ width: header.getSize() }}
                        />
                    ))}
                    <col />
                </colgroup>
                <thead>
                    <tr>
                        {selection && (
                            <th
                                scope="col"
                                className={cn(headCell, 'left-0 z-[4] pl-3')}
                            >
                                <SelectCheckbox
                                    label="Select every row on this page"
                                    checked={
                                        rowIds.length > 0 &&
                                        pickedCount === rowIds.length
                                    }
                                    indeterminate={pickedCount > 0}
                                    onChange={(isOn) =>
                                        selection.setMany(rowIds, isOn)
                                    }
                                    className="align-middle"
                                />
                            </th>
                        )}
                        {headers.map((header) => {
                            const columnId = header.column.id;
                            const isIdentifier = columnId === identifierColumn;
                            const direction =
                                sort?.column === columnId
                                    ? sort.direction
                                    : null;
                            const position = shownIds.indexOf(columnId);

                            return (
                                <th
                                    key={header.id}
                                    scope="col"
                                    aria-sort={
                                        direction === 'asc'
                                            ? 'ascending'
                                            : direction === 'desc'
                                              ? 'descending'
                                              : undefined
                                    }
                                    className={cn(
                                        headCell,
                                        'border-r',
                                        isIdentifier &&
                                            'z-[4] sm:left-(--sticky-left)',
                                    )}
                                >
                                    <ColumnHeader
                                        label={
                                            <table.FlexRender header={header} />
                                        }
                                        icon={
                                            header.column.columnDef.meta
                                                ?.icon ?? Type
                                        }
                                        align={
                                            header.column.columnDef.meta?.align
                                        }
                                        direction={direction}
                                        filter={filters.find(
                                            (filter) => filter.key === columnId,
                                        )}
                                        onSort={
                                            onSortChange &&
                                            header.column.getCanSort()
                                                ? (next) =>
                                                      onSortChange({
                                                          column: columnId,
                                                          direction: next,
                                                      })
                                                : undefined
                                        }
                                        onMoveLeft={
                                            !isIdentifier && position > 0
                                                ? () =>
                                                      prefs.moveTo(
                                                          columnId,
                                                          shownIds[
                                                              position - 1
                                                          ],
                                                      )
                                                : undefined
                                        }
                                        onMoveRight={
                                            !isIdentifier &&
                                            position < shownIds.length - 1
                                                ? () =>
                                                      prefs.moveTo(
                                                          columnId,
                                                          shownIds[
                                                              position + 1
                                                          ],
                                                      )
                                                : undefined
                                        }
                                        onHide={
                                            isIdentifier
                                                ? undefined
                                                : () => prefs.hide(columnId)
                                        }
                                    />
                                    <span
                                        role="separator"
                                        aria-orientation="vertical"
                                        aria-label={`Resize the ${fields.find((field) => field.id === columnId)?.label ?? ''} column`}
                                        onMouseDown={header.getResizeHandler()}
                                        onTouchStart={header.getResizeHandler()}
                                        onDoubleClick={() =>
                                            header.column.resetSize()
                                        }
                                        className={cn(
                                            'absolute top-0 right-0 h-full w-1.5 cursor-col-resize touch-none after:absolute after:inset-y-0 after:right-0 after:w-0.5 hover:after:bg-primary/50',
                                            header.column.getIsResizing() &&
                                                'after:bg-primary',
                                        )}
                                    />
                                </th>
                            );
                        })}
                        <th scope="col" className={headCell}>
                            <AddColumnMenu
                                fields={hiddenFields}
                                onShow={prefs.show}
                                customizeHref={customizeHref}
                            />
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {rows.length === 0 && empty && (
                        <tr>
                            <td
                                colSpan={headers.length + (selection ? 2 : 1)}
                                className="border-b border-divider p-0"
                            >
                                <div className="sticky left-0 w-fit max-w-full">
                                    {empty}
                                </div>
                            </td>
                        </tr>
                    )}
                    {rows.map((row) => {
                        const isSelected =
                            selection?.isSelected(row.id) ?? false;
                        const tint = isSelected
                            ? 'bg-[color-mix(in_srgb,var(--primary)_8%,var(--background))]'
                            : 'bg-background group-hover/row:bg-muted';

                        const isEditable = canEdit?.(row.original) ?? false;
                        const cells = row.getAllCells();
                        const editableIds = isEditable
                            ? cells
                                  .filter(
                                      (cell) =>
                                          cell.column.columnDef.meta?.editor,
                                  )
                                  .map((cell) => cell.column.id)
                            : [];

                        return (
                            <tr key={row.id} className="group/row">
                                {selection && (
                                    <td
                                        className={cn(
                                            bodyCell,
                                            tint,
                                            'sticky left-0 z-[2] pl-3',
                                        )}
                                    >
                                        <SelectCheckbox
                                            label={`Select ${rowLabel?.(row.original) ?? 'row'}`}
                                            checked={isSelected}
                                            onChange={() =>
                                                selection.toggle(row.id)
                                            }
                                            className="align-middle"
                                        />
                                    </td>
                                )}
                                {cells.map((cell) => {
                                    const columnId = cell.column.id;
                                    const meta = cell.column.columnDef.meta;
                                    const isIdentifier =
                                        columnId === identifierColumn;
                                    const editor = isEditable
                                        ? meta?.editor
                                        : undefined;
                                    const isEditing =
                                        editor !== undefined &&
                                        editing?.rowId === row.id &&
                                        editing.columnId === columnId;
                                    const edit = () =>
                                        setEditing({ rowId: row.id, columnId });
                                    const open =
                                        isIdentifier && onOpen
                                            ? () => onOpen(row.original)
                                            : undefined;
                                    const onClick = editor ? edit : open;
                                    const label = `${fields.find((field) => field.id === columnId)?.label ?? ''}${rowLabel ? ` of ${rowLabel(row.original)}` : ''}`;
                                    const close: RecordCellClose = (then) => {
                                        const position =
                                            editableIds.indexOf(columnId);
                                        const nextId =
                                            then === 'next'
                                                ? editableIds[position + 1]
                                                : then === 'previous'
                                                  ? editableIds[position - 1]
                                                  : undefined;

                                        setEditing(
                                            nextId
                                                ? {
                                                      rowId: row.id,
                                                      columnId: nextId,
                                                  }
                                                : null,
                                        );

                                        if (then === 'focus') {
                                            requestAnimationFrame(() =>
                                                container.current
                                                    ?.querySelector<HTMLElement>(
                                                        `[data-edit-cell="${CSS.escape(cell.id)}"]`,
                                                    )
                                                    ?.focus(),
                                            );
                                        }
                                    };

                                    return (
                                        <td
                                            key={cell.id}
                                            onClick={
                                                isEditing ? undefined : onClick
                                            }
                                            className={cn(
                                                bodyCell,
                                                tint,
                                                'border-r',
                                                isIdentifier &&
                                                    'z-[2] sm:sticky sm:left-(--sticky-left)',
                                                // Above the cells after it, which the editor may cover.
                                                isEditing &&
                                                    cn(
                                                        'relative overflow-visible',
                                                        !isIdentifier &&
                                                            'z-[1]',
                                                    ),
                                            )}
                                        >
                                            <div
                                                className={cn(
                                                    'group/cell relative flex h-full min-w-0 items-center px-2',
                                                    meta?.align === 'right' &&
                                                        'justify-end',
                                                    onClick &&
                                                        cn(
                                                            'cursor-pointer',
                                                            cellOutline,
                                                        ),
                                                )}
                                            >
                                                <table.FlexRender cell={cell} />
                                                {!isEditing &&
                                                    (editor || open) && (
                                                        <span className="absolute top-1/2 right-1 flex -translate-y-1/2 gap-1 opacity-0 group-hover/cell:opacity-100 focus-within:opacity-100">
                                                            {editor && (
                                                                <button
                                                                    type="button"
                                                                    data-edit-cell={
                                                                        cell.id
                                                                    }
                                                                    aria-label={`Edit ${label}`}
                                                                    onClick={(
                                                                        event,
                                                                    ) => {
                                                                        event.stopPropagation();
                                                                        edit();
                                                                    }}
                                                                    className={
                                                                        cellButton
                                                                    }
                                                                >
                                                                    <Pencil className="size-3" />
                                                                </button>
                                                            )}
                                                            {open && (
                                                                <button
                                                                    type="button"
                                                                    aria-label={`Open ${rowLabel?.(row.original) ?? 'record'}`}
                                                                    onClick={(
                                                                        event,
                                                                    ) => {
                                                                        event.stopPropagation();
                                                                        open();
                                                                    }}
                                                                    className={
                                                                        cellButton
                                                                    }
                                                                >
                                                                    <ArrowUpRight className="size-3.5" />
                                                                </button>
                                                            )}
                                                        </span>
                                                    )}
                                            </div>
                                            {isEditing && (
                                                // Menus render elsewhere on the page but their clicks still
                                                // bubble here, where they would open or edit the cell again.
                                                <div
                                                    className="contents"
                                                    onClick={(event) =>
                                                        event.stopPropagation()
                                                    }
                                                >
                                                    {editor({
                                                        row: row.original,
                                                        close,
                                                    })}
                                                </div>
                                            )}
                                        </td>
                                    );
                                })}
                                <td className={cn(bodyCell, tint)} />
                            </tr>
                        );
                    })}
                    {onAdd && (
                        <tr
                            onClick={onAdd}
                            className="group/row cursor-pointer text-subtle-foreground"
                        >
                            {selection && (
                                <td
                                    className={cn(
                                        bodyCell,
                                        'sticky left-0 z-[2] bg-background pl-3 group-hover/row:bg-muted',
                                    )}
                                >
                                    <Plus className="size-3.5" />
                                </td>
                            )}
                            <td
                                className={cn(
                                    bodyCell,
                                    'z-[2] bg-background group-hover/row:bg-muted sm:sticky sm:left-(--sticky-left)',
                                )}
                            >
                                <button
                                    type="button"
                                    className="flex h-full w-full items-center gap-1.5 px-2 outline-none focus-visible:text-foreground"
                                >
                                    {!selection && (
                                        <Plus className="size-3.5" />
                                    )}
                                    {addLabel}
                                </button>
                            </td>
                            <td
                                colSpan={headers.length}
                                className={cn(
                                    bodyCell,
                                    'bg-background group-hover/row:bg-muted',
                                )}
                            />
                        </tr>
                    )}
                </tbody>
                {total !== undefined && (
                    <tfoot>
                        <tr>
                            {selection && (
                                <td className={cn(footCell, 'left-0 z-[4]')} />
                            )}
                            {headers.map((header) => {
                                const columnId = header.column.id;
                                const meta = header.column.columnDef.meta;
                                const isIdentifier =
                                    columnId === identifierColumn;
                                const calculation =
                                    prefs.calculations[columnId];

                                return (
                                    <td
                                        key={header.id}
                                        className={cn(
                                            footCell,
                                            isIdentifier &&
                                                'z-[4] sm:left-(--sticky-left)',
                                        )}
                                    >
                                        {meta?.calculate && (
                                            <RecordCalculationCell
                                                kind={meta.calculate}
                                                label={
                                                    fields.find(
                                                        (field) =>
                                                            field.id ===
                                                            columnId,
                                                    )?.label ?? ''
                                                }
                                                calculation={calculation}
                                                value={
                                                    calculation === 'count_all'
                                                        ? total
                                                        : calculationValues[
                                                              columnId
                                                          ]
                                                }
                                                isFirst={isIdentifier}
                                                onChange={(next) =>
                                                    prefs.setCalculation(
                                                        columnId,
                                                        next,
                                                    )
                                                }
                                            />
                                        )}
                                    </td>
                                );
                            })}
                            <td className={footCell} />
                        </tr>
                    </tfoot>
                )}
            </table>
        </div>
    );
}

/**
 * A column's name in the header row. It opens a menu when there is anything
 * to do with the column: filter or sort by it, move it or hide it.
 */
function ColumnHeader({
    label,
    icon: Icon,
    align,
    direction,
    filter,
    onSort,
    onMoveLeft,
    onMoveRight,
    onHide,
}: {
    label: ReactNode;
    icon: LucideIcon;
    align?: 'left' | 'right';
    direction: 'asc' | 'desc' | null;
    filter?: RecordFilter;
    onSort?: (direction: 'asc' | 'desc') => void;
    onMoveLeft?: () => void;
    onMoveRight?: () => void;
    onHide?: () => void;
}) {
    const content = (
        <>
            <Icon className="size-3.5 shrink-0" />
            <span className="truncate">{label}</span>
            {direction === 'asc' && <ArrowUp className="size-3 shrink-0" />}
            {direction === 'desc' && <ArrowDown className="size-3 shrink-0" />}
            {filter && filter.value !== null && (
                <ListFilter className="size-3 shrink-0 text-primary" />
            )}
        </>
    );
    const layout = cn(
        'flex h-full w-full min-w-0 items-center gap-1.5 px-2',
        align === 'right' && 'justify-end',
    );
    const canMove = onMoveLeft !== undefined || onMoveRight !== undefined;

    if (!filter && !onSort && !canMove && !onHide) {
        return <div className={layout}>{content}</div>;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className={cn(
                    layout,
                    'outline-none hover:bg-muted focus-visible:bg-muted data-[state=open]:bg-muted',
                )}
            >
                {content}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-48">
                {filter && (
                    <DropdownMenuSub>
                        <DropdownMenuSubTrigger>
                            <ListFilter />
                            Filter
                        </DropdownMenuSubTrigger>
                        <DropdownMenuSubContent className="max-h-72 w-52 overflow-y-auto">
                            <RecordFilterChoices filter={filter} />
                        </DropdownMenuSubContent>
                    </DropdownMenuSub>
                )}
                {onSort && (
                    <>
                        <DropdownMenuItem onSelect={() => onSort('asc')}>
                            <ArrowUp />
                            Sort ascending
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={() => onSort('desc')}>
                            <ArrowDown />
                            Sort descending
                        </DropdownMenuItem>
                    </>
                )}
                {(filter || onSort) && (canMove || onHide) && (
                    <DropdownMenuSeparator />
                )}
                {onHide && (
                    <>
                        <DropdownMenuItem
                            disabled={!onMoveLeft}
                            onSelect={onMoveLeft}
                        >
                            <ArrowLeft />
                            Move left
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            disabled={!onMoveRight}
                            onSelect={onMoveRight}
                        >
                            <ArrowRight />
                            Move right
                        </DropdownMenuItem>
                        <DropdownMenuItem onSelect={onHide}>
                            <EyeOff />
                            Hide
                        </DropdownMenuItem>
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * The "+" after the last column: the columns that are hidden, to add one.
 */
function AddColumnMenu({
    fields,
    onShow,
    customizeHref,
}: {
    fields: RecordField[];
    onShow: (columnId: string) => void;
    customizeHref?: string;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [term, setTerm] = useState('');
    const search = useRef<HTMLInputElement>(null);
    const matches = fields.filter((field) =>
        field.label.toLowerCase().includes(term.trim().toLowerCase()),
    );

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        // The menu takes the focus as it opens; typing should search instead.
        const frame = requestAnimationFrame(() => search.current?.focus());

        return () => cancelAnimationFrame(frame);
    }, [isOpen]);

    return (
        <DropdownMenu
            open={isOpen}
            onOpenChange={(next) => {
                setIsOpen(next);
                setTerm('');
            }}
        >
            <DropdownMenuTrigger
                aria-label="Add a column"
                className="flex size-8 items-center justify-center outline-none hover:bg-muted focus-visible:bg-muted data-[state=open]:bg-muted"
            >
                <Plus className="size-3.5" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-56 p-0">
                <input
                    ref={search}
                    type="search"
                    value={term}
                    onChange={(event) => setTerm(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            event.currentTarget
                                .closest('[role="menu"]')
                                ?.querySelector<HTMLElement>(
                                    '[role="menuitem"]',
                                )
                                ?.focus();
                        } else if (event.key === 'Enter' && matches[0]) {
                            onShow(matches[0].id);
                            setIsOpen(false);
                            setTerm('');
                        } else if (event.key !== 'Escape') {
                            // Typing searches; it mustn't jump to a menu item.
                            event.stopPropagation();
                        }
                    }}
                    placeholder="Search fields"
                    aria-label="Search fields"
                    className="h-9 w-full border-b bg-transparent px-3 text-sm outline-none placeholder:text-subtle-foreground"
                />
                <div className="max-h-64 overflow-y-auto p-1">
                    {matches.length === 0 ? (
                        <p className="px-2 py-1.5 text-xs text-muted-foreground">
                            {fields.length === 0
                                ? 'Every field is already a column.'
                                : 'No fields match.'}
                        </p>
                    ) : (
                        matches.map((field) => (
                            <DropdownMenuItem
                                key={field.id}
                                onSelect={() => onShow(field.id)}
                            >
                                <field.icon />
                                <span className="truncate">{field.label}</span>
                            </DropdownMenuItem>
                        ))
                    )}
                </div>
                {customizeHref && (
                    <div className="border-t p-1">
                        <DropdownMenuItem asChild>
                            <Link href={customizeHref}>
                                <Settings />
                                Customize fields
                            </Link>
                        </DropdownMenuItem>
                    </div>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * The line under a record table that pages through it, when there is more
 * than one page. The count of records is in the table's own footer.
 */
export function RecordTablePager<TRow>({
    page,
    only,
}: {
    page: Paginated<TRow>;
    /** The paginated prop, which is all a page change reloads. */
    only: string;
}) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <div className="flex h-8 shrink-0 items-center justify-end gap-1 pr-2 text-[13px] text-subtle-foreground md:pr-3">
            <>
                <span className="tabular-nums">
                    Page {page.current_page} of {page.last_page}
                </span>
                {[
                    {
                        label: 'Previous page',
                        url: page.prev_page_url,
                        icon: ChevronLeft,
                    },
                    {
                        label: 'Next page',
                        url: page.next_page_url,
                        icon: ChevronRight,
                    },
                ].map(({ label, url, icon: Icon }) =>
                    url ? (
                        <Link
                            key={label}
                            href={url}
                            only={[only]}
                            preserveScroll
                            preserveState
                            aria-label={label}
                            className="flex size-6 items-center justify-center rounded-md text-soft-foreground hover:bg-muted hover:text-foreground"
                        >
                            <Icon className="size-3.5" />
                        </Link>
                    ) : (
                        <span
                            key={label}
                            aria-hidden
                            className="flex size-6 items-center justify-center opacity-40"
                        >
                            <Icon className="size-3.5" />
                        </span>
                    ),
                )}
            </>
        </div>
    );
}
