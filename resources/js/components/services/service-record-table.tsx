import { router, useHttp } from '@inertiajs/react';
import type { RequestPayload } from '@inertiajs/core';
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
    SlidersHorizontal,
    Tag,
    Wallet,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';
import { isFilterableCustomField } from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import { billingPeriodLabel } from '@/components/rates/billing-period';
import type { RecordCalculationValues } from '@/components/record-table/record-calculations';
import { RecordChip } from '@/components/record-table/record-cells';
import { recordCustomFieldColumns } from '@/components/record-table/record-custom-field-columns';
import {
    RecordSelectEditor,
    RecordTextEditor,
} from '@/components/record-table/record-editors';
import type { RecordCellEditorContext } from '@/components/record-table/record-editors';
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
import type { TicketSelection } from '@/components/tickets/ticket-bulk';
import type { RecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { timeAgo } from '@/lib/format';
import { formatCents } from '@/lib/money';
import { visitWithQuery } from '@/lib/query';
import {
    activate,
    deactivate,
    formOptions,
    patch,
    rate as changeRate,
    show,
} from '@/routes/services';
import type {
    CustomField,
    CustomFieldValues,
    Option,
    Paginated,
    Rate,
    ServiceFormOptions,
    ServiceListItem,
} from '@/types';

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

type EditorContext = RecordCellEditorContext<ServiceListItem>;

/** The details a cell of the table can change, as the server names them. */
type ServiceChanges = Partial<
    Pick<
        ServiceListItem,
        | 'name'
        | 'short_name'
        | 'quantity'
        | 'auto_renew'
        | 'billing_starts_on'
        | 'ends_on'
        | 'location_id'
    >
> & { custom_fields?: CustomFieldValues };

/**
 * Shows a change in the row at once, and sends it. The list a page holds as
 * `services` goes back to what it was if the server turns the change down;
 * what the server works out from it, such as the rental, comes back with the
 * reload. `shown` is what the row shows meanwhile.
 */
function sendChange(
    service: ServiceListItem,
    method: 'patch' | 'put' | 'post',
    url: string,
    data: RequestPayload,
    shown: Partial<ServiceListItem>,
): void {
    router
        .optimistic<{ services?: Paginated<ServiceListItem> }>((props) =>
            props.services
                ? {
                      services: {
                          ...props.services,
                          data: props.services.data.map((row) =>
                              row.id === service.id
                                  ? {
                                        ...row,
                                        ...shown,
                                        custom_fields: {
                                            ...row.custom_fields,
                                            ...shown.custom_fields,
                                        },
                                        custom_field_labels: {
                                            ...row.custom_field_labels,
                                            ...shown.custom_field_labels,
                                        },
                                    }
                                  : row,
                          ),
                      },
                  }
                : {},
        )
        .visit(url, {
            method,
            data,
            only: ['services'],
            // One save mustn't cancel the one before it.
            async: true,
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => {
                const message = Object.values(errors)[0];

                if (message) {
                    toast.error(message);
                }
            },
        });
}

/**
 * Saves details changed in a cell. `shown` is what the row shows that the
 * server works out, such as a location's name; `labels` names the records a
 * changed record link now points at.
 */
function saveService(
    service: ServiceListItem,
    changes: ServiceChanges,
    shown: Partial<ServiceListItem> = {},
    labels: Record<string, string> = {},
): void {
    sendChange(service, 'patch', patch.url(service.id), changes, {
        ...changes,
        ...shown,
        custom_field_labels: labels,
    });
}

/**
 * An editor for one of the service's own lines of text, numbers or days.
 */
function textEditor(
    label: string,
    read: (service: ServiceListItem) => string | number | null,
    change: (value: string | null) => ServiceChanges,
    options: Pick<
        Parameters<typeof RecordTextEditor>[0],
        'type' | 'placeholder' | 'maxLength' | 'isRequired'
    > = {},
) {
    return ({ row, close }: EditorContext) => (
        <RecordTextEditor
            label={label}
            value={read(row)}
            onSave={(value) => saveService(row, change(value))}
            close={close}
            {...options}
        />
    );
}

const noFormOptions: ServiceFormOptions = {
    currency: '',
    rates: [],
    locations: [],
    contacts: [],
    statuses: [],
    billingPeriods: [],
};

/**
 * The rates and locations the service can be moved to, fetched as a menu
 * opens so one added a moment ago is there; null until they arrive.
 */
function useServiceFormOptions(serviceId: string): ServiceFormOptions | null {
    const [options, setOptions] = useState<ServiceFormOptions | null>(null);
    const http = useHttp<Record<string, never>, ServiceFormOptions>();

    useEffect(() => {
        void http
            .get(formOptions.url(serviceId))
            .then(setOptions)
            .catch(() => setOptions(noFormOptions));

        return () => http.cancel();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [serviceId]);

    return options;
}

/**
 * Moves the service to another rate priced in its company's currency. It
 * goes through the service's own rate change, so it shows in its activity.
 */
function RateEditor({ row, close }: EditorContext) {
    const options = useServiceFormOptions(row.id);

    return (
        <RecordSelectEditor
            label="Rate"
            value={row.rate_id}
            options={(options?.rates ?? []).map((rate) => ({
                value: rate.id,
                label: rate.path,
            }))}
            isLoading={options === null}
            onSave={(rateId) => {
                const picked = options?.rates.find(
                    (rate) => rate.id === rateId,
                );

                if (rateId && picked) {
                    sendChange(
                        row,
                        'put',
                        changeRate.url(row.id),
                        { rate_id: rateId },
                        {
                            rate_id: rateId,
                            rate: row.rate && {
                                ...row.rate,
                                id: rateId,
                                name: picked.name,
                            },
                        },
                    );
                }
            }}
            close={close}
        />
    );
}

function LocationEditor({ row, close }: EditorContext) {
    const options = useServiceFormOptions(row.id);

    return (
        <RecordSelectEditor
            label="Location"
            value={row.location_id}
            options={(options?.locations ?? []).map((location) => ({
                value: location.id,
                label: location.name,
            }))}
            none="None"
            isLoading={options === null}
            onSave={(locationId) =>
                saveService(
                    row,
                    { location_id: locationId },
                    {
                        location_name:
                            options?.locations.find(
                                (location) => location.id === locationId,
                            )?.name ?? null,
                    },
                )
            }
            close={close}
        />
    );
}

/**
 * Turns the service on or off with its own actions, so each shows in its
 * activity. An archived service is restored from its page instead.
 */
function StatusEditor({ row, close }: EditorContext) {
    const isArchived = row.lifecycle === 'archived';

    useEffect(() => {
        if (isArchived) {
            toast.info('Restore the service from its page first.');
            close('focus');
        }
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    if (isArchived) {
        return null;
    }

    return (
        <RecordSelectEditor
            label="Status"
            value={row.status}
            options={[
                { value: 'active', label: serviceLifecycleLabels.active },
                { value: 'inactive', label: serviceLifecycleLabels.inactive },
            ]}
            onSave={(next) => {
                const isActive = next === 'active';

                sendChange(
                    row,
                    'post',
                    isActive ? activate.url(row.id) : deactivate.url(row.id),
                    {},
                    {
                        status: isActive ? 'active' : 'inactive',
                        lifecycle: isActive ? 'active' : 'inactive',
                    },
                );
            }}
            close={close}
        />
    );
}

function AutoRenewEditor({ row, close }: EditorContext) {
    return (
        <RecordSelectEditor
            label="Auto-renew"
            value={row.auto_renew ? 'yes' : 'no'}
            options={[
                { value: 'yes', label: 'Yes' },
                { value: 'no', label: 'No' },
            ]}
            onSave={(next) => saveService(row, { auto_renew: next === 'yes' })}
            close={close}
        />
    );
}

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

const builtInColumns = column.columns([
    column.accessor('name', {
        id: SERVICE_IDENTIFIER_COLUMN,
        header: 'Name',
        size: 220,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Box,
            editor: textEditor(
                'Name',
                (service) => service.name,
                (name) => ({ name: name ?? '' }),
                { maxLength: 255, isRequired: true },
            ),
        },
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
        meta: {
            calculate: 'text',
            icon: Tag,
            editor: textEditor(
                'Short name',
                (service) => service.short_name,
                (shortName) => ({ short_name: shortName }),
                { maxLength: 255, placeholder: 'Made from the name' },
            ),
        },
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
        meta: {
            calculate: 'text',
            icon: Receipt,
            editor: (context) => <RateEditor {...context} />,
        },
        cell: (info) => <Muted text={info.getValue()} />,
    }),
    column.accessor('quantity', {
        id: 'quantity',
        header: 'Quantity',
        size: 96,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: Hash,
            align: 'right',
            editor: textEditor(
                'Quantity',
                (service) => service.quantity,
                (quantity) => ({ quantity: Number(quantity) }),
                { type: 'number', isRequired: true },
            ),
        },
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
        meta: {
            calculate: 'text',
            icon: CircleDot,
            editor: (context) => <StatusEditor {...context} />,
        },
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
        meta: {
            calculate: 'boolean',
            icon: Repeat,
            editor: (context) => <AutoRenewEditor {...context} />,
        },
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
        meta: {
            calculate: 'date',
            icon: CalendarCheck,
            editor: textEditor(
                'Billing starts',
                (service) => service.billing_starts_on,
                (day) => ({ billing_starts_on: day }),
                { type: 'date' },
            ),
        },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('ends_on', {
        id: 'ends_on',
        header: 'Expires',
        size: 128,
        enableSorting: true,
        meta: {
            calculate: 'date',
            icon: CalendarX,
            editor: textEditor(
                'Expires',
                (service) => service.ends_on,
                (day) => ({ ends_on: day }),
                { type: 'date' },
            ),
        },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('location_name', {
        id: 'location',
        header: 'Location',
        size: 160,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: MapPin,
            editor: (context) => <LocationEditor {...context} />,
        },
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
 * Every column the services table can show: the built-in ones, then one for
 * each of the team's service custom fields, as `cf:<id>`. A company's own
 * Services tab leaves out the company with `withoutCompany`.
 */
export function useServiceColumns(
    customFields: CustomField[],
    withoutCompany = false,
): RecordTableColumn<ServiceListItem>[] {
    return useMemo(
        () => [
            ...builtInColumns.filter(
                (builtIn) => !withoutCompany || builtIn.id !== 'customer',
            ),
            ...recordCustomFieldColumns<ServiceListItem>(
                customFields,
                (service, customFieldValues, labels) =>
                    saveService(
                        service,
                        { custom_fields: customFieldValues },
                        {},
                        labels,
                    ),
            ),
        ],
        [customFields, withoutCompany],
    );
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
    /** Filters on custom fields, by field id. */
    custom_fields: Record<string, string>;
    sort: string;
    direction: 'asc' | 'desc';
};

const INITIAL_SORT: DataTableSort = { column: 'name', direction: 'asc' };

const YES_NO = [
    { value: '1', label: 'Yes' },
    { value: '0', label: 'No' },
];

/**
 * The view bar's filters and sort for a services list, kept in the URL. The
 * rates offered are the live ones, and the picked one even when archived.
 * `companies` adds a Company filter, for the list of every company's.
 */
export function useServiceListView(
    filters: ServiceListFilters,
    statuses: Option[],
    rates: Rate[],
    customFields: CustomField[],
    companies?: { id: string; name: string }[],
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
        ...(companies
            ? [
                  {
                      key: 'customer',
                      label: 'Company',
                      icon: Building2,
                      value: filters.customer,
                      choices: companies.map((company) => ({
                          value: company.id,
                          label: company.name,
                      })),
                      onChange: (customer: string | null) => set({ customer }),
                  },
              ]
            : []),
        {
            key: 'status',
            label: 'Status',
            icon: CircleDot,
            value: filters.status,
            choices: statuses.map((status) => ({
                value: status.value,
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
            choices: YES_NO,
            onChange: (autoRenew) => set({ auto_renew: autoRenew }),
        },
        ...customFields.filter(isFilterableCustomField).map((field) => ({
            key: `cf:${field.id}`,
            label: field.name,
            icon: SlidersHorizontal,
            value: filters.custom_fields[field.id] ?? null,
            choices:
                field.type === 'checkbox'
                    ? YES_NO
                    : [
                          { value: 'none', label: `No ${field.name}` },
                          ...field.options.map((option) => ({
                              value: option.id,
                              label: option.name,
                              hue: option.hue,
                          })),
                      ],
            onChange: (value: string | null) =>
                set({ [`cf[${field.id}]`]: value }),
        })),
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
                ...(companies ? { customer: null } : {}),
                sort: null,
                direction: null,
                ...Object.fromEntries(
                    Object.keys(filters.custom_fields).map((id) => [
                        `cf[${id}]`,
                        null,
                    ]),
                ),
            }),
        isFiltered: Boolean(
            filters.search ||
            filters.status ||
            filters.rate ||
            filters.auto_renew ||
            (companies && filters.customer) ||
            Object.keys(filters.custom_fields).length > 0,
        ),
    };
}

/**
 * The services as a record table. Cells are changed in place by those who
 * may update the service, and the name's chip or ↗ opens the service's page;
 * the page owns the columns, the sort and the filters so its view bar can
 * share them. With a `selection`, rows can be picked for a bulk change.
 */
export default function ServiceRecordTable({
    services,
    columns,
    prefs,
    sort,
    onSortChange,
    filters,
    selection,
    onAdd,
    customizeHref,
    total,
    calculationValues,
    className,
}: {
    services: ServiceListItem[];
    columns: RecordTableColumn<ServiceListItem>[];
    prefs: RecordTablePrefs;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    filters: RecordFilter[];
    selection?: TicketSelection;
    onAdd?: () => void;
    customizeHref?: string;
    /** How many services match across every page. */
    total: number;
    calculationValues: RecordCalculationValues;
    className?: string;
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
            selection={selection}
            rowLabel={(service) => service.name}
            onOpen={(service) => router.visit(show.url(service.id))}
            canEdit={(service) => service.can.update === true}
            onAdd={onAdd}
            customizeHref={customizeHref}
            total={total}
            calculationValues={calculationValues}
            empty={
                <p className="px-3 py-6 text-sm text-muted-foreground">
                    No services match. Check the spelling, or clear a filter.
                </p>
            }
            className={className}
        />
    );
}
