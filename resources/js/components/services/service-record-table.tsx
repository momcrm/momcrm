import { router } from '@inertiajs/react';
import {
    Box,
    Building2,
    Calendar,
    CalendarClock,
    CalendarCheck,
    CalendarX,
    CircleDot,
    Hash,
    MapPin,
    Receipt,
    Repeat,
    Tag,
    Wallet,
} from 'lucide-react';
import type { DataTableSort } from '@/components/data-table';
import { billingPeriodLabel } from '@/components/rates/billing-period';
import type { RecordCalculationValues } from '@/components/record-table/record-calculations';
import { RecordChip } from '@/components/record-table/record-cells';
import RecordTable, {
    recordTableColumns,
} from '@/components/record-table/record-table';
import type {
    RecordFilter,
    RecordTableColumn,
} from '@/components/record-table/record-table';
import {
    formatDay,
    serviceLifecycleLabels,
} from '@/components/services/service-detail';
import StatusPill from '@/components/status-pill';
import type { RecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { timeAgo } from '@/lib/format';
import { formatCents } from '@/lib/money';
import { visitWithQuery } from '@/lib/query';
import { show } from '@/routes/services';
import type { Option, Rate, ServiceListItem } from '@/types';

const column = recordTableColumns<ServiceListItem>();

/** The column that names the service: always first, never hidden. */
export const SERVICE_IDENTIFIER_COLUMN = 'name';

/** The columns a browser shows until someone picks their own. */
export const DEFAULT_SERVICE_COLUMNS = [
    'customer',
    'short_name',
    'rate',
    'quantity',
    'rental',
    'status',
    'auto_renew',
    'next_invoice',
    'location',
    'updated_at',
];

/** The footer shows how many services match until someone picks otherwise. */
export const DEFAULT_SERVICE_CALCULATIONS = { name: 'count_all' };

/** What a services list reloads when its search, filters or sort change. */
export const SERVICE_LIST_RELOAD = ['services', 'filters'];

const lifecycleTones = {
    active: 'success',
    inactive: 'warning',
    archived: 'neutral',
} as const;

/** A calendar day, or nothing when there is none. */
function Day({ day }: { day: string | null | undefined }) {
    return day ? <span>{formatDay(day)}</span> : null;
}

function Muted({ text }: { text: string | null | undefined }) {
    return text ? <span className="truncate">{text}</span> : null;
}

const allColumns = column.columns([
    column.accessor('name', {
        id: SERVICE_IDENTIFIER_COLUMN,
        header: 'Name',
        size: 220,
        enableSorting: true,
        meta: { calculate: 'text', icon: Box },
        cell: (info) => (
            <RecordChip
                name={info.getValue()}
                href={show.url(info.row.original.id)}
            />
        ),
    }),
    column.accessor('customer_name', {
        id: 'customer',
        header: 'Company',
        size: 184,
        enableSorting: true,
        meta: { calculate: 'text', icon: Building2 },
        cell: (info) => <Muted text={info.getValue()} />,
    }),
    column.accessor('short_name', {
        id: 'short_name',
        header: 'Short name',
        size: 144,
        enableSorting: true,
        meta: { calculate: 'text', icon: Tag },
        cell: (info) =>
            info.getValue() ? (
                <span className="truncate font-mono text-xs">
                    {info.getValue()}
                </span>
            ) : null,
    }),
    column.accessor((service) => service.rate?.name ?? null, {
        id: 'rate',
        header: 'Rate',
        size: 184,
        enableSorting: true,
        meta: { calculate: 'text', icon: Receipt },
        cell: (info) => <Muted text={info.getValue()} />,
    }),
    column.accessor('quantity', {
        id: 'quantity',
        header: 'Quantity',
        size: 96,
        enableSorting: true,
        meta: { calculate: 'number', icon: Hash, align: 'right' },
        cell: (info) => <span className="tabular-nums">{info.getValue()}</span>,
    }),
    column.accessor('rental_in_cents', {
        id: 'rental',
        header: 'Rental',
        size: 152,
        meta: { icon: Wallet, align: 'right' },
        cell: (info) =>
            info.getValue() == null ? null : (
                <span className="truncate tabular-nums">
                    {formatCents(info.getValue(), info.row.original.currency)}
                    <span className="text-muted-foreground">
                        {' / '}
                        {billingPeriodLabel(
                            info.row.original
                                .effective_billing_period_in_months,
                        )}
                    </span>
                </span>
            ),
    }),
    column.accessor('lifecycle', {
        id: 'status',
        header: 'Status',
        size: 112,
        enableSorting: true,
        meta: { calculate: 'text', icon: CircleDot },
        cell: (info) => (
            <StatusPill tone={lifecycleTones[info.getValue()]}>
                {serviceLifecycleLabels[info.getValue()]}
            </StatusPill>
        ),
    }),
    column.accessor('auto_renew', {
        id: 'auto_renew',
        header: 'Auto-renew',
        size: 112,
        enableSorting: true,
        meta: { calculate: 'boolean', icon: Repeat },
        cell: (info) =>
            info.getValue() ? (
                <span>Yes</span>
            ) : (
                <span className="text-subtle-foreground">No</span>
            ),
    }),
    column.accessor((service) => service.next_invoice?.starts_on ?? null, {
        id: 'next_invoice',
        header: 'Next invoice',
        size: 128,
        meta: { icon: CalendarClock },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('billing_starts_on', {
        id: 'billing_starts_on',
        header: 'Billing starts',
        size: 128,
        enableSorting: true,
        meta: { calculate: 'date', icon: CalendarCheck },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('ends_on', {
        id: 'ends_on',
        header: 'Expires',
        size: 128,
        enableSorting: true,
        meta: { calculate: 'date', icon: CalendarX },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('location_name', {
        id: 'location',
        header: 'Location',
        size: 160,
        enableSorting: true,
        meta: { calculate: 'text', icon: MapPin },
        cell: (info) => <Muted text={info.getValue()} />,
    }),
    column.accessor('updated_at', {
        id: 'updated_at',
        header: 'Updated',
        size: 128,
        enableSorting: true,
        meta: { calculate: 'date', icon: Calendar },
        cell: (info) =>
            info.getValue() ? <span>{timeAgo(info.getValue())}</span> : null,
    }),
]);

/**
 * Every column the services table can show. A company's own Services tab
 * leaves out the company with `withoutCompany`.
 */
export function serviceColumns(
    withoutCompany = false,
): RecordTableColumn<ServiceListItem>[] {
    return withoutCompany
        ? allColumns.filter((each) => each.id !== 'customer')
        : allColumns;
}

/** What a services list is narrowed and ordered by, as the server sent it. */
export type ServiceListFilters = {
    search: string | null;
    /** A lifecycle; with none, archived services are left out. */
    status: string | null;
    rate: string | null;
    customer: string | null;
    /** '1' for those that renew by themselves, '0' for the others. */
    auto_renew: string | null;
    sort: string;
    direction: 'asc' | 'desc';
};

const INITIAL_SORT: DataTableSort = { column: 'name', direction: 'asc' };

/**
 * The view bar's filters and sort for a services list, kept in the URL. The
 * rates offered are the live ones, and the picked one even when archived.
 */
export function useServiceListView(
    filters: ServiceListFilters,
    statuses: Option[],
    rates: Rate[],
): {
    recordFilters: RecordFilter[];
    sort: DataTableSort;
    initialSort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    reset: () => void;
    isFiltered: boolean;
} {
    const set = (changes: Record<string, string | null>) =>
        visitWithQuery(changes, { only: SERVICE_LIST_RELOAD });
    const sort: DataTableSort = {
        column: filters.sort,
        direction: filters.direction,
    };
    const onSortChange = (next: DataTableSort) =>
        set({
            sort: next.column === INITIAL_SORT.column ? null : next.column,
            direction:
                next.direction === INITIAL_SORT.direction
                    ? null
                    : next.direction,
        });
    const offeredRates = rates.filter(
        (rate) => !rate.is_archived || rate.id === filters.rate,
    );

    const recordFilters: RecordFilter[] = [
        {
            key: 'status',
            label: 'Status',
            icon: CircleDot,
            value: filters.status,
            choices: statuses.map((status) => ({
                value: String(status.value),
                label: status.label,
            })),
            onChange: (status) => set({ status }),
        },
        ...(offeredRates.length > 0
            ? [
                  {
                      key: 'rate',
                      label: 'Rate',
                      icon: Receipt,
                      value: filters.rate,
                      choices: offeredRates.map((rate) => ({
                          value: rate.id,
                          label: rate.path,
                      })),
                      onChange: (rate: string | null) => set({ rate }),
                  },
              ]
            : []),
        {
            key: 'auto_renew',
            label: 'Auto-renew',
            icon: Repeat,
            value: filters.auto_renew,
            choices: [
                { value: '1', label: 'Yes' },
                { value: '0', label: 'No' },
            ],
            onChange: (autoRenew) => set({ auto_renew: autoRenew }),
        },
    ];

    return {
        recordFilters,
        sort,
        initialSort: INITIAL_SORT,
        onSortChange,
        reset: () =>
            set({
                search: null,
                status: null,
                rate: null,
                auto_renew: null,
                sort: null,
                direction: null,
            }),
        isFiltered: Boolean(
            filters.search ||
            filters.status ||
            filters.rate ||
            filters.auto_renew,
        ),
    };
}

/**
 * The services as a record table. The name's chip or ↗ opens the service's
 * page; the page owns the columns, the sort and the filters so its view bar
 * can share them.
 */
export default function ServiceRecordTable({
    services,
    columns,
    prefs,
    sort,
    onSortChange,
    filters,
    onAdd,
    total,
    calculationValues,
}: {
    services: ServiceListItem[];
    columns: RecordTableColumn<ServiceListItem>[];
    prefs: RecordTablePrefs;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    filters: RecordFilter[];
    onAdd?: () => void;
    /** How many services match across every page. */
    total: number;
    calculationValues: RecordCalculationValues;
}) {
    return (
        <RecordTable
            columns={columns}
            data={services}
            getRowId={(service) => service.id}
            identifierColumn={SERVICE_IDENTIFIER_COLUMN}
            prefs={prefs}
            sort={sort}
            onSortChange={onSortChange}
            filters={filters}
            rowLabel={(service) => service.name}
            onOpen={(service) => router.visit(show.url(service.id))}
            onAdd={onAdd}
            total={total}
            calculationValues={calculationValues}
            empty={
                <p className="px-3 py-6 text-sm text-muted-foreground">
                    No services match. Check the spelling, or clear a filter.
                </p>
            }
        />
    );
}
