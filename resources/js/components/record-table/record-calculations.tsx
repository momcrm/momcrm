import { useHttp, usePage } from '@inertiajs/react';
import { Check, ChevronDown, ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { formatDay } from '@/lib/dates';
import { cn } from '@/lib/utils';

/** What a column holds, as far as working out a figure over it goes. */
export type RecordColumnKind = 'text' | 'number' | 'date' | 'boolean';

/** A figure the footer can show under a column, as the server names it. */
export type RecordCalculation =
    | 'count_all'
    | 'count_empty'
    | 'count_not_empty'
    | 'count_unique'
    | 'count_true'
    | 'count_false'
    | 'percent_empty'
    | 'percent_not_empty'
    | 'sum'
    | 'average'
    | 'min'
    | 'max'
    | 'earliest'
    | 'latest';

/** The figures the server worked out, by column id. */
export type RecordCalculationValues = Record<
    string,
    number | string | null | undefined
>;

/**
 * Each figure's name in the menu, its short name in the footer, and the
 * kinds of column it is offered for (any, when left out).
 */
const calculations: Record<
    RecordCalculation,
    { label: string; short: string; kinds?: RecordColumnKind[] }
> = {
    count_all: { label: 'Count all', short: 'Count all' },
    count_empty: { label: 'Count empty', short: 'Empty' },
    count_not_empty: { label: 'Count not empty', short: 'Not empty' },
    count_unique: { label: 'Count unique values', short: 'Unique' },
    count_true: { label: 'Count true', short: 'True', kinds: ['boolean'] },
    count_false: { label: 'Count false', short: 'False', kinds: ['boolean'] },
    percent_empty: { label: 'Percent empty', short: 'Empty' },
    percent_not_empty: { label: 'Percent not empty', short: 'Not empty' },
    earliest: { label: 'Earliest date', short: 'Earliest', kinds: ['date'] },
    latest: { label: 'Latest date', short: 'Latest', kinds: ['date'] },
    min: { label: 'Min', short: 'Min', kinds: ['number'] },
    max: { label: 'Max', short: 'Max', kinds: ['number'] },
    average: { label: 'Average', short: 'Average', kinds: ['number'] },
    sum: { label: 'Sum', short: 'Sum', kinds: ['number'] },
};

type MenuPage = 'count' | 'percent' | 'date' | 'more';

/** The menu's pages, each a group of figures. */
const pages: Record<MenuPage, { label: string; options: RecordCalculation[] }> =
    {
        count: {
            label: 'Count',
            options: [
                'count_all',
                'count_empty',
                'count_not_empty',
                'count_unique',
                'count_true',
                'count_false',
            ],
        },
        percent: {
            label: 'Percent',
            options: ['percent_empty', 'percent_not_empty'],
        },
        date: { label: 'Date', options: ['earliest', 'latest'] },
        more: {
            label: 'More options',
            options: ['min', 'max', 'average', 'sum'],
        },
    };

function isCalculation(value: string): value is RecordCalculation {
    return value in calculations;
}

/** Whether the figure means anything for a column of this kind. */
function appliesTo(calculation: RecordCalculation, kind: RecordColumnKind) {
    return calculations[calculation].kinds?.includes(kind) ?? true;
}

const numberFormat = new Intl.NumberFormat(undefined, {
    maximumFractionDigits: 2,
});

function formatValue(
    calculation: RecordCalculation,
    value: number | string | null,
): string {
    if (value === null) {
        return '—';
    }

    if (calculation === 'earliest' || calculation === 'latest') {
        return formatDay(String(value));
    }

    const number = numberFormat.format(Number(value));

    return calculation.startsWith('percent_') ? `${number}%` : number;
}

/**
 * The footer figures picked for a record table, worked out by the server over
 * every record the page's search and filters match. They are fetched again
 * when the filters change, when a different figure is picked, and when
 * `refreshKey` changes (pass the rows, so a change made in a cell shows).
 * "Count all" is left to the table, which knows the total already.
 *
 * `endpoint` takes the page's own query string plus `calc[<column>]=<figure>`.
 * A query string of its own, such as the company a tab narrows the list to,
 * is kept and wins over the page's.
 */
export function useRecordCalculations(
    endpoint: string,
    picked: Record<string, string>,
    shownIds: string[],
    refreshKey: unknown,
): RecordCalculationValues {
    const { url } = usePage();
    const [values, setValues] = useState<RecordCalculationValues>({});
    const http = useHttp<
        Record<string, never>,
        { values: RecordCalculationValues }
    >();
    const [path, endpointQuery = ''] = endpoint.split('?');
    const query = new URLSearchParams(url.split('?')[1] ?? '');

    ['page', 'sort', 'direction'].forEach((key) => query.delete(key));
    new URLSearchParams(endpointQuery).forEach((value, key) =>
        query.set(key, value),
    );
    Object.entries(picked)
        .filter(
            ([columnId, calculation]) =>
                shownIds.includes(columnId) &&
                isCalculation(calculation) &&
                calculation !== 'count_all',
        )
        .sort(([a], [b]) => a.localeCompare(b))
        .forEach(([columnId, calculation]) =>
            query.set(`calc[${columnId}]`, calculation),
        );

    const asks = [...query.keys()].some((key) => key.startsWith('calc['));
    const requestUrl = `${path}?${query.toString()}`;

    useEffect(() => {
        if (!asks) {
            return;
        }

        http.cancel();
        void http
            .get(requestUrl)
            .then((response) => setValues(response.values))
            .catch(() => undefined);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [requestUrl, refreshKey]);

    return values;
}

function MenuOption({
    isSelected,
    onSelect,
    children,
}: {
    isSelected: boolean;
    onSelect: () => void;
    children: ReactNode;
}) {
    return (
        <DropdownMenuItem onSelect={onSelect}>
            <span className="flex-1 truncate">{children}</span>
            {isSelected && <Check className="size-3.5" />}
        </DropdownMenuItem>
    );
}

/**
 * The foot of one column: the figure picked for it, or "Calculate" when the
 * cell is pointed at (always, under the first column). Its menu groups the
 * figures in pages, each opened in place: Count, Percent, Date for dates and
 * More options for numbers.
 */
export function RecordCalculationCell({
    kind,
    label,
    calculation,
    value,
    isFirst = false,
    onChange,
}: {
    kind: RecordColumnKind;
    /** The column's name, which the figure's label ends with. */
    label: string;
    calculation: string | undefined;
    /** The figure; undefined while it is being worked out. */
    value: number | string | null | undefined;
    /** Whether this is the first column, where "Calculate" always shows. */
    isFirst?: boolean;
    onChange: (calculation: RecordCalculation | null) => void;
}) {
    const [page, setPage] = useState<MenuPage | null>(null);
    const current =
        calculation !== undefined &&
        isCalculation(calculation) &&
        appliesTo(calculation, kind)
            ? calculation
            : null;
    const offered = (Object.keys(pages) as MenuPage[]).filter((key) =>
        pages[key].options.some((option) => appliesTo(option, kind)),
    );
    const caption = current
        ? current === 'count_all'
            ? calculations[current].short
            : `${calculations[current].short} of ${label}`
        : null;
    const none = (
        <MenuOption
            isSelected={current === null}
            onSelect={() => onChange(null)}
        >
            None
        </MenuOption>
    );

    return (
        <DropdownMenu onOpenChange={(isOpen) => !isOpen && setPage(null)}>
            <DropdownMenuTrigger
                aria-label={caption ?? `Calculate ${label}`}
                className="group/calc flex h-full w-full min-w-0 items-center gap-1 px-2 outline-none hover:bg-muted focus-visible:bg-muted data-[state=open]:bg-muted"
            >
                {current ? (
                    <span className="flex min-w-0 flex-1 items-center justify-end gap-1">
                        <span className="truncate" title={caption ?? ''}>
                            {caption}
                        </span>
                        {value !== undefined && (
                            <span className="shrink-0 text-foreground tabular-nums">
                                {formatValue(current, value)}
                            </span>
                        )}
                    </span>
                ) : (
                    <span
                        className={cn(
                            'flex min-w-0 flex-1 items-center justify-between gap-1',
                            !isFirst &&
                                'opacity-0 group-hover/calc:opacity-100 group-focus-visible/calc:opacity-100 group-data-[state=open]/calc:opacity-100',
                        )}
                    >
                        <span className="truncate">Calculate</span>
                        <ChevronDown className="size-3.5 shrink-0" />
                    </span>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-52">
                {page === null ? (
                    <>
                        {offered.map((key) => (
                            <DropdownMenuItem
                                key={key}
                                onSelect={(event) => {
                                    event.preventDefault();
                                    setPage(key);
                                }}
                            >
                                <span className="flex-1">
                                    {pages[key].label}
                                </span>
                                <ChevronRight className="size-3.5 text-subtle-foreground" />
                            </DropdownMenuItem>
                        ))}
                        {none}
                    </>
                ) : (
                    <>
                        <DropdownMenuItem
                            onSelect={(event) => {
                                event.preventDefault();
                                setPage(null);
                            }}
                            className="font-medium"
                        >
                            <ChevronLeft />
                            {pages[page].label}
                        </DropdownMenuItem>
                        <DropdownMenuSeparator />
                        {pages[page].options
                            .filter((option) => appliesTo(option, kind))
                            .map((option) => (
                                <MenuOption
                                    key={option}
                                    isSelected={current === option}
                                    onSelect={() => onChange(option)}
                                >
                                    {calculations[option].label}
                                </MenuOption>
                            ))}
                        {none}
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
