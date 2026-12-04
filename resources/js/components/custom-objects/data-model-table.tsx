import { Archive, ArrowDown, ArrowUp, Filter, Search } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

/**
 * The pieces the data model's settings pages are built from: a section's
 * heading, the search box and filter above a table, a sortable column header
 * and the look of a row and of a quiet button.
 */

/** A table row: 32px tall, tinted when pointed at. */
export const tableRowClass =
    'relative grid h-8 items-center rounded-md transition-colors duration-300';

/** The rows of a table, between its header and the rule beneath it. */
export const tableBodyClass =
    'flex flex-col gap-0.5 border-b border-border/70 py-2 empty:py-[9px]';

/** A bordered, barely tinted button, for an action that isn't the main one. */
export const quietButtonClass =
    'inline-flex items-center gap-1 rounded-md border border-foreground/[0.04] bg-foreground/[0.02] px-2 text-[13px] font-medium text-muted-foreground transition-colors hover:bg-foreground/[0.04] disabled:pointer-events-none disabled:opacity-50';

export type SortDirection = 'asc' | 'desc';

/** Lower case and without accents, so "Cafe" finds "Café". */
export function normalise(text: string): string {
    return text
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .trim();
}

export function SectionHeading({
    title,
    description,
}: {
    title: string;
    description: string;
}) {
    return (
        <div className="mb-4">
            <h2 className="text-[13px] leading-4 font-semibold">{title}</h2>
            <p className="mt-2 text-[13px] leading-5 text-muted-foreground">
                {description}
            </p>
        </div>
    );
}

/**
 * The search box above a table, with a filter menu that shows or hides what
 * has been archived.
 */
export function TableToolbar({
    search,
    onSearch,
    placeholder,
    showArchived,
    onShowArchived,
}: {
    search: string;
    onSearch: (search: string) => void;
    placeholder: string;
    showArchived: boolean;
    onShowArchived: (show: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-2 pb-2">
            <label className="flex h-8 min-w-0 flex-1 items-center gap-1 rounded-md border bg-foreground/[0.02] px-2 focus-within:border-primary">
                <Search
                    className="size-4 shrink-0 text-subtle-foreground"
                    strokeWidth={1.6}
                />
                <input
                    type="search"
                    value={search}
                    onChange={(event) => onSearch(event.target.value)}
                    placeholder={placeholder}
                    aria-label={placeholder.replace(/\.+$/, '')}
                    className="h-full min-w-0 flex-1 bg-transparent text-[13px] outline-none placeholder:font-medium placeholder:text-subtle-foreground/70 [&::-webkit-search-cancel-button]:hidden"
                />
            </label>

            <DropdownMenu>
                <DropdownMenuTrigger
                    aria-label="Filter"
                    className="flex size-8 shrink-0 items-center justify-center rounded-md border border-foreground/[0.04] bg-foreground/[0.02] text-muted-foreground transition-colors outline-none hover:bg-foreground/[0.04] focus-visible:border-primary data-[state=open]:border-primary"
                >
                    <Filter className="size-4" strokeWidth={1.6} />
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    align="end"
                    sideOffset={8}
                    className="w-[200px] p-1"
                >
                    <DropdownMenuItem
                        role="menuitemcheckbox"
                        aria-checked={showArchived}
                        onSelect={(event) => {
                            event.preventDefault();
                            onShowArchived(!showArchived);
                        }}
                        className="h-8 gap-2 px-1 text-[13px] text-muted-foreground"
                    >
                        <Archive className="size-4" strokeWidth={1.6} />
                        <span className="flex-1">Archived</span>
                        <span
                            aria-hidden
                            className={cn(
                                'flex h-4 w-6 shrink-0 items-center rounded-full px-0.5 transition-colors',
                                showArchived
                                    ? 'justify-end bg-primary'
                                    : 'bg-muted-foreground/25',
                            )}
                        >
                            <span className="size-3 rounded-full bg-white" />
                        </span>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}

/**
 * A column's name. Clicking it sorts the table by that column.
 */
export function ColumnHeader({
    label,
    align = 'left',
    direction,
    onSort,
}: {
    label: string;
    align?: 'left' | 'right';
    direction: SortDirection | null;
    onSort: () => void;
}) {
    const Arrow = direction === 'asc' ? ArrowUp : ArrowDown;

    return (
        <div
            role="columnheader"
            aria-sort={
                direction === null
                    ? undefined
                    : direction === 'asc'
                      ? 'ascending'
                      : 'descending'
            }
        >
            <button
                type="button"
                onClick={onSort}
                className={cn(
                    'flex h-8 w-full items-center gap-1 px-2 font-medium text-subtle-foreground',
                    align === 'right' && 'flex-row-reverse',
                )}
            >
                {label}
                {direction !== null && (
                    <Arrow className="size-3.5" strokeWidth={1.6} />
                )}
            </button>
        </div>
    );
}
