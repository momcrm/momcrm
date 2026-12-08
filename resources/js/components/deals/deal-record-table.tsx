import { router, usePage } from '@inertiajs/react';
import {
    Building2,
    Calendar,
    CalendarCheck,
    CalendarClock,
    CalendarRange,
    CircleDot,
    CircleUserRound,
    Coins,
    Handshake,
    Percent,
    Radio,
    Scale,
    SlidersHorizontal,
    UserRound,
} from 'lucide-react';
import { useMemo } from 'react';
import { isFilterableCustomField } from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import {
    DealChoice,
    dealAmount,
    saveDeal,
    useChangeDealStatus,
    useDealSources,
    useDealStatuses,
} from '@/components/deals/deal-meta';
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
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import type { RecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { formatDay } from '@/lib/dates';
import { timeAgo } from '@/lib/format';
import { visitWithQuery } from '@/lib/query';
import { show } from '@/routes/deals';
import { show as showCustomer } from '@/routes/customers';
import type {
    CustomField,
    CustomerOption,
    DealListItem,
    Option,
} from '@/types';

const column = recordTableColumns<DealListItem>();

/** The column that names the deal: always first, never hidden. */
export const DEAL_IDENTIFIER_COLUMN = 'name';

/** The columns a browser shows until someone picks their own. */
export const DEFAULT_DEAL_COLUMNS = [
    'status',
    'customer',
    'amount',
    'probability',
    'weighted_amount',
    'expected_close_on',
    'owner',
    'updated_at',
];

/**
 * The footer counts the deals and adds up their amounts until someone
 * picks otherwise.
 */
export const DEFAULT_DEAL_CALCULATIONS = {
    name: 'count_all',
    amount: 'sum',
    weighted_amount: 'sum',
};

type EditorContext = RecordCellEditorContext<DealListItem>;

/** What the deals page sends besides the deals, which cells read. */
type DealPageProps = {
    members: CustomerOption[];
    customers: CustomerOption[];
    contacts: CustomerOption[];
    currencies: Option[];
};

/** A company's name as its picker shows it: "ACME · Acme Pty Ltd". */
function optionName(options: CustomerOption[], id: string | null) {
    return options.find((option) => option.id === id)?.name ?? null;
}

function NameEditor({ row, close }: EditorContext) {
    return (
        <RecordTextEditor
            label="Name"
            value={row.name}
            maxLength={255}
            isRequired
            onSave={(name) => name && saveDeal(row, { name }, { name })}
            close={close}
        />
    );
}

function StatusEditor({ row, close }: EditorContext) {
    const statuses = useDealStatuses(row.status_id);
    const changeStatus = useChangeDealStatus();

    return (
        <RecordSelectEditor
            label="Status"
            value={row.status_id}
            options={statuses.map((status) => ({
                value: status.id,
                label: status.name,
                hue: status.hue,
            }))}
            onSave={(statusId) => statusId && changeStatus(row, statusId)}
            close={close}
        />
    );
}

function CustomerEditor({ row, close }: EditorContext) {
    const { customers } = usePage<DealPageProps>().props;

    return (
        <RecordSelectEditor
            label="Company"
            value={row.customer_id}
            options={customers.map((customer) => ({
                value: customer.id,
                label: customer.name,
            }))}
            none="No company"
            onSave={(customerId) =>
                saveDeal(
                    row,
                    { customer_id: customerId },
                    { customer_name: optionName(customers, customerId) },
                )
            }
            close={close}
        />
    );
}

function ContactEditor({ row, close }: EditorContext) {
    const { contacts } = usePage<DealPageProps>().props;

    return (
        <RecordSelectEditor
            label="Contact"
            value={row.contact_id}
            options={contacts.map((contact) => ({
                value: contact.id,
                label: contact.name,
            }))}
            none="No contact"
            onSave={(contactId) =>
                saveDeal(
                    row,
                    { contact_id: contactId },
                    {
                        contact_name:
                            optionName(contacts, contactId)?.split(' · ')[0] ??
                            null,
                    },
                )
            }
            close={close}
        />
    );
}

function AmountEditor({ row, close }: EditorContext) {
    return (
        <RecordTextEditor
            label="Amount"
            type="number"
            inputMode="decimal"
            value={
                row.amount_in_cents === null ? null : row.amount_in_cents / 100
            }
            onSave={(value) =>
                saveDeal(row, {
                    amount_in_cents:
                        value === null || value === ''
                            ? null
                            : Math.round(Number(value) * 100),
                })
            }
            close={close}
        />
    );
}

function ProbabilityEditor({ row, close }: EditorContext) {
    return (
        <RecordTextEditor
            label="Probability"
            type="number"
            inputMode="decimal"
            placeholder="0–100"
            value={row.probability}
            onSave={(value) =>
                saveDeal(row, {
                    probability:
                        value === null || value === ''
                            ? null
                            : Math.min(100, Math.max(0, Math.round(+value))),
                })
            }
            close={close}
        />
    );
}

function CurrencyEditor({ row, close }: EditorContext) {
    const { currencies } = usePage<DealPageProps>().props;

    return (
        <RecordSelectEditor
            label="Currency"
            value={row.currency}
            options={currencies}
            onSave={(currency) => currency && saveDeal(row, { currency })}
            close={close}
        />
    );
}

function ExpectedCloseEditor({ row, close }: EditorContext) {
    return (
        <RecordTextEditor
            label="Expected close"
            type="date"
            value={row.expected_close_on}
            onSave={(value) => saveDeal(row, { expected_close_on: value })}
            close={close}
        />
    );
}

function SourceEditor({ row, close }: EditorContext) {
    const sources = useDealSources(row.source_id);

    return (
        <RecordSelectEditor
            label="Source"
            value={row.source_id}
            options={sources.map((source) => ({
                value: source.id,
                label: source.name,
                hue: source.hue,
            }))}
            none="None"
            onSave={(sourceId) => saveDeal(row, { source_id: sourceId })}
            close={close}
        />
    );
}

function OwnerEditor({ row, close }: EditorContext) {
    const { members } = usePage<DealPageProps>().props;

    return (
        <RecordSelectEditor
            label="Owner"
            value={row.owner_id}
            options={members.map((member) => ({
                value: member.id,
                label: member.name,
            }))}
            none="Nobody"
            onSave={(ownerId) => saveDeal(row, { owner_id: ownerId })}
            close={close}
        />
    );
}

function Status({ statusId }: { statusId: string | null }) {
    return (
        <DealChoice choices={useDealStatuses(statusId)} choiceId={statusId} />
    );
}

function Source({ sourceId }: { sourceId: string | null }) {
    return (
        <DealChoice choices={useDealSources(sourceId)} choiceId={sourceId} />
    );
}

function Owner({ ownerId }: { ownerId: string | null }) {
    const { members } = usePage<DealPageProps>().props;
    const name = optionName(members, ownerId);

    return name ? (
        <span className="inline-flex min-w-0 items-center gap-1.5">
            <AssigneeAvatar name={name} />
            <span className="truncate">{name}</span>
        </span>
    ) : null;
}

function Day({ day }: { day: string | null }) {
    return day ? <span className="tabular-nums">{formatDay(day)}</span> : null;
}

function Money({ row, cents }: { row: DealListItem; cents: number | null }) {
    return (
        <span className="ml-auto tabular-nums">{dealAmount(row, cents)}</span>
    );
}

const builtInColumns = column.columns([
    column.accessor('name', {
        id: DEAL_IDENTIFIER_COLUMN,
        header: 'Name',
        size: 220,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Handshake,
            editor: (context) => <NameEditor {...context} />,
        },
        cell: (info) => (
            <RecordChip
                name={info.getValue()}
                href={show.url(info.row.original.id)}
            />
        ),
    }),
    column.accessor('status_id', {
        id: 'status',
        header: 'Status',
        size: 148,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: CircleDot,
            editor: (context) => <StatusEditor {...context} />,
        },
        cell: (info) => <Status statusId={info.getValue()} />,
    }),
    column.accessor('customer_name', {
        id: 'customer',
        header: 'Company',
        size: 184,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Building2,
            editor: (context) => <CustomerEditor {...context} />,
        },
        cell: (info) =>
            info.getValue() && info.row.original.customer_id ? (
                <RecordChip
                    name={info.getValue() ?? ''}
                    href={showCustomer.url(info.row.original.customer_id)}
                />
            ) : null,
    }),
    column.accessor('contact_name', {
        id: 'contact',
        header: 'Contact',
        size: 168,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: UserRound,
            editor: (context) => <ContactEditor {...context} />,
        },
        cell: (info) => <span className="truncate">{info.getValue()}</span>,
    }),
    column.accessor('amount_in_cents', {
        id: 'amount',
        header: 'Amount',
        size: 136,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: Coins,
            editor: (context) => <AmountEditor {...context} />,
        },
        cell: (info) => (
            <Money row={info.row.original} cents={info.getValue()} />
        ),
    }),
    column.accessor('probability', {
        id: 'probability',
        header: 'Probability',
        size: 112,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: Percent,
            editor: (context) => <ProbabilityEditor {...context} />,
        },
        cell: (info) =>
            info.getValue() === null ? null : (
                <span className="ml-auto tabular-nums">{info.getValue()}%</span>
            ),
    }),
    column.accessor('weighted_amount_in_cents', {
        id: 'weighted_amount',
        header: 'Weighted amount',
        size: 144,
        meta: {
            calculate: 'number',
            icon: Scale,
        },
        cell: (info) => (
            <Money row={info.row.original} cents={info.getValue()} />
        ),
    }),
    column.accessor('currency', {
        id: 'currency',
        header: 'Currency',
        size: 104,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Coins,
            editor: (context) => <CurrencyEditor {...context} />,
        },
        cell: (info) => <span>{info.getValue()}</span>,
    }),
    column.accessor('expected_close_on', {
        id: 'expected_close_on',
        header: 'Expected close',
        size: 136,
        enableSorting: true,
        meta: {
            calculate: 'date',
            icon: CalendarRange,
            editor: (context) => <ExpectedCloseEditor {...context} />,
        },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('closed_on', {
        id: 'closed_on',
        header: 'Closed',
        size: 128,
        enableSorting: true,
        meta: {
            calculate: 'date',
            icon: CalendarCheck,
        },
        cell: (info) => <Day day={info.getValue()} />,
    }),
    column.accessor('source_id', {
        id: 'source',
        header: 'Source',
        size: 144,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Radio,
            editor: (context) => <SourceEditor {...context} />,
        },
        cell: (info) => <Source sourceId={info.getValue()} />,
    }),
    column.accessor('owner_id', {
        id: 'owner',
        header: 'Owner',
        size: 160,
        meta: {
            calculate: 'text',
            icon: CircleUserRound,
            editor: (context) => <OwnerEditor {...context} />,
        },
        cell: (info) => <Owner ownerId={info.getValue()} />,
    }),
    column.accessor('created_at', {
        id: 'created_at',
        header: 'Created',
        size: 128,
        enableSorting: true,
        meta: {
            calculate: 'date',
            icon: Calendar,
        },
        cell: (info) => <span>{timeAgo(info.getValue())}</span>,
    }),
    column.accessor('updated_at', {
        id: 'updated_at',
        header: 'Updated',
        size: 128,
        enableSorting: true,
        meta: {
            calculate: 'date',
            icon: CalendarClock,
        },
        cell: (info) => <span>{timeAgo(info.getValue())}</span>,
    }),
]);

/**
 * Every column the deal table can show: the built-in ones, then one for
 * each of the team's custom fields, as `cf:<id>`.
 */
export function useDealColumns(
    customFields: CustomField[],
): RecordTableColumn<DealListItem>[] {
    return useMemo(
        () => [
            ...builtInColumns,
            ...recordCustomFieldColumns<DealListItem>(
                customFields,
                (deal, customFieldValues, labels) =>
                    saveDeal(
                        deal,
                        { custom_fields: customFieldValues },
                        {},
                        labels,
                    ),
            ),
        ],
        [customFields],
    );
}

/** What the deal list is narrowed and ordered by, as the server sent it. */
export type DealListFilters = {
    /** The record table, or a board with a column per status. */
    view: 'table' | 'board';
    search: string | null;
    status: string | null;
    source: string | null;
    /** A company's id. */
    customer: string | null;
    /** A member's id, or 'none' for deals nobody owns. */
    owner: string | null;
    /** Filters on custom fields, by field id. */
    custom_fields: Record<string, string>;
    sort: string;
    direction: 'asc' | 'desc';
};

/** What the deal list reloads when its search, filters or sort change. */
export const DEAL_LIST_RELOAD = ['deals', 'filters'];

const YES_NO = [
    { value: '1', label: 'Yes' },
    { value: '0', label: 'No' },
];

/**
 * The view bar's filters and sort for the deal list, kept in the URL. A
 * sort equal to `initialSort` is left out of it. A company's Deals tab has
 * no company filter: its deals are all that company's.
 */
export function useDealListView(
    filters: DealListFilters,
    customFields: CustomField[],
    initialSort: DataTableSort,
    { isForCustomer = false }: { isForCustomer?: boolean } = {},
): {
    recordFilters: RecordFilter[];
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    reset: () => void;
    isFiltered: boolean;
} {
    const { members, customers } = usePage<DealPageProps>().props;
    const statuses = useDealStatuses(filters.status);
    const sources = useDealSources(filters.source);
    const set = (changes: Record<string, string | null>) =>
        visitWithQuery(changes, { only: DEAL_LIST_RELOAD });
    const sort: DataTableSort = {
        column: filters.sort,
        direction: filters.direction,
    };
    const onSortChange = (next: DataTableSort) =>
        set({
            sort: next.column === initialSort.column ? null : next.column,
            direction:
                next.direction === initialSort.direction
                    ? null
                    : next.direction,
        });

    const recordFilters: RecordFilter[] = [
        {
            key: 'status',
            label: 'Status',
            icon: CircleDot,
            value: filters.status,
            choices: statuses.map((status) => ({
                value: status.id,
                label: status.name,
                hue: status.hue,
            })),
            onChange: (status) => set({ status }),
        },
        ...(isForCustomer
            ? []
            : [
                  {
                      key: 'customer',
                      label: 'Company',
                      icon: Building2,
                      value: filters.customer,
                      choices: customers.map((customer) => ({
                          value: customer.id,
                          label: customer.name,
                      })),
                      onChange: (customer: string | null) => set({ customer }),
                  },
              ]),
        {
            key: 'source',
            label: 'Source',
            icon: Radio,
            value: filters.source,
            choices: sources.map((source) => ({
                value: source.id,
                label: source.name,
                hue: source.hue,
            })),
            onChange: (source) => set({ source }),
        },
        {
            key: 'owner',
            label: 'Owner',
            icon: CircleUserRound,
            value: filters.owner,
            choices: [
                { value: 'none', label: 'Nobody' },
                ...members.map((member) => ({
                    value: member.id,
                    label: member.name,
                })),
            ],
            onChange: (owner) => set({ owner }),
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

    const reset = () =>
        set({
            search: null,
            status: null,
            source: null,
            customer: null,
            owner: null,
            sort: null,
            direction: null,
            ...Object.fromEntries(
                Object.keys(filters.custom_fields).map((id) => [
                    `cf[${id}]`,
                    null,
                ]),
            ),
        });

    return {
        recordFilters,
        sort,
        onSortChange,
        reset,
        isFiltered: Boolean(
            filters.search ||
            filters.status ||
            filters.source ||
            (!isForCustomer && filters.customer) ||
            filters.owner ||
            Object.keys(filters.custom_fields).length > 0,
        ),
    };
}

/**
 * The deals as a record table. Cells are changed in place by those who may
 * update the deal, and the name's chip or ↗ opens the deal's page; the page
 * owns the columns, the sort and the filters so its view bar can share them.
 */
export default function DealRecordTable({
    deals,
    columns,
    prefs,
    sort,
    onSortChange,
    filters,
    onAdd,
    customizeHref,
    total,
    calculationValues,
    className,
}: {
    deals: DealListItem[];
    columns: RecordTableColumn<DealListItem>[];
    prefs: RecordTablePrefs;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    filters: RecordFilter[];
    onAdd?: () => void;
    customizeHref?: string;
    /** How many deals match across every page. */
    total: number;
    calculationValues: RecordCalculationValues;
    className?: string;
}) {
    return (
        <RecordTable
            columns={columns}
            data={deals}
            getRowId={(deal) => deal.id}
            identifierColumn={DEAL_IDENTIFIER_COLUMN}
            prefs={prefs}
            sort={sort}
            onSortChange={onSortChange}
            filters={filters}
            rowLabel={(deal) => deal.name}
            onOpen={(deal) => router.visit(show.url(deal.id))}
            canEdit={(deal) => deal.can.update === true}
            onAdd={onAdd}
            customizeHref={customizeHref}
            total={total}
            calculationValues={calculationValues}
            empty={
                <p className="px-3 py-6 text-sm text-muted-foreground">
                    No deals match. Check the spelling, or clear a filter.
                </p>
            }
            className={className}
        />
    );
}
