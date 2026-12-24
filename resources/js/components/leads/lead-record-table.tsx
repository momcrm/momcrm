import { router, usePage } from '@inertiajs/react';
import {
    BriefcaseBusiness,
    Building2,
    Calendar,
    CalendarClock,
    CircleDot,
    CircleUserRound,
    Coins,
    Factory,
    Flame,
    Globe,
    Handshake,
    Mail,
    MailCheck,
    Phone,
    Radio,
    SlidersHorizontal,
    Smartphone,
    UserRound,
    UsersRound,
} from 'lucide-react';
import { useMemo, useRef } from 'react';
import { isFilterableCustomField } from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import EmailScore, {
    EMAIL_SCORE_FILTER_CHOICES,
} from '@/components/email-preferences/email-score';
import {
    MARKETING_FILTER_CHOICES,
    MarketingStatusBadge,
} from '@/components/email-preferences/marketing-emails';
import {
    LeadChoice,
    leadName,
    saveLead,
    useChangeLeadStatus,
    useLeadSources,
    useLeadStatuses,
} from '@/components/leads/lead-meta';
import type { LeadChanges } from '@/components/leads/lead-meta';
import type { RecordCalculationValues } from '@/components/record-table/record-calculations';
import {
    RecordChip,
    RecordLinkPill,
} from '@/components/record-table/record-cells';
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
import { timeAgo } from '@/lib/format';
import { formatCents } from '@/lib/money';
import { visitWithQuery } from '@/lib/query';
import { show } from '@/routes/leads';
import type {
    CustomField,
    CustomerOption,
    LeadListItem,
    Option,
} from '@/types';

const column = recordTableColumns<LeadListItem>();

/** The column that names the lead: always first, never hidden. */
export const LEAD_IDENTIFIER_COLUMN = 'name';

/** The columns a browser shows until someone picks their own. */
export const DEFAULT_LEAD_COLUMNS = [
    'status',
    'organization',
    'email',
    'mobile_phone',
    'source',
    'owner',
    'updated_at',
];

/** The footer shows how many leads match until someone picks otherwise. */
export const DEFAULT_LEAD_CALCULATIONS = { name: 'count_all' };

type EditorContext = RecordCellEditorContext<LeadListItem>;

/** What the leads page sends besides the leads, which cells read. */
type LeadPageProps = {
    members: CustomerOption[];
    employeeOptions: Option[];
};

/**
 * An editor for one of the lead's own lines of text.
 */
function textEditor(
    label: string,
    field: keyof Pick<
        LeadChanges,
        | 'email'
        | 'mobile_phone'
        | 'phone'
        | 'job_title'
        | 'organization'
        | 'website'
        | 'industry'
    >,
    options: Pick<
        Parameters<typeof RecordTextEditor>[0],
        'inputMode' | 'placeholder' | 'maxLength'
    > = {},
) {
    return ({ row, close }: EditorContext) => (
        <RecordTextEditor
            label={label}
            value={row[field]}
            onSave={(value) =>
                saveLead(
                    row,
                    { [field]: value },
                    field === 'organization' || field === 'email'
                        ? {
                              name: leadName(row.first_name, row.last_name, {
                                  ...row,
                                  [field]: value,
                              }),
                          }
                        : {},
                )
            }
            close={close}
            maxLength={255}
            {...options}
        />
    );
}

/**
 * The first and last name side by side, as a person's name is edited
 * elsewhere. A lead with an organisation may have no name.
 */
function NameEditor({ row, close }: EditorContext) {
    const firstInput = useRef<HTMLInputElement>(null);
    const lastInput = useRef<HTMLInputElement>(null);
    const isDone = useRef(false);

    const finish = (isSaved: boolean, then?: 'focus') => {
        if (isDone.current) {
            return;
        }

        isDone.current = true;

        const firstName = firstInput.current?.value.trim() || null;
        const lastName = lastInput.current?.value.trim() || null;

        if (
            isSaved &&
            (firstName !== null || row.organization) &&
            (firstName !== row.first_name || lastName !== row.last_name)
        ) {
            saveLead(
                row,
                { first_name: firstName, last_name: lastName },
                {
                    full_name: [firstName, lastName].filter(Boolean).join(' '),
                    name: leadName(firstName, lastName, row),
                },
            );
        }

        close(then);
    };

    return (
        <div
            onBlur={(event) => {
                if (!event.currentTarget.contains(event.relatedTarget)) {
                    finish(true);
                }
            }}
            onKeyDown={(event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    finish(true, 'focus');
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    finish(false, 'focus');
                }
            }}
            className="absolute top-0 left-0 flex h-[calc(100%+1px)] w-[calc(100%+1px)] min-w-72 rounded-[4px] border border-primary bg-background text-[13px] shadow-md"
        >
            <input
                ref={firstInput}
                autoFocus
                defaultValue={row.first_name ?? ''}
                placeholder="First name"
                maxLength={255}
                aria-label="First name"
                onFocus={(event) => event.currentTarget.select()}
                className="min-w-0 flex-1 border-r bg-transparent px-2 outline-none placeholder:text-subtle-foreground"
            />
            <input
                ref={lastInput}
                defaultValue={row.last_name ?? ''}
                placeholder="Last name"
                maxLength={255}
                aria-label="Last name"
                className="min-w-0 flex-1 bg-transparent px-2 outline-none placeholder:text-subtle-foreground"
            />
        </div>
    );
}

function StatusEditor({ row, close }: EditorContext) {
    const statuses = useLeadStatuses(row.status_id);
    const changeStatus = useChangeLeadStatus();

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

function SourceEditor({ row, close }: EditorContext) {
    const sources = useLeadSources(row.source_id);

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
            onSave={(sourceId) => saveLead(row, { source_id: sourceId })}
            close={close}
        />
    );
}

function OwnerEditor({ row, close }: EditorContext) {
    const { members } = usePage<LeadPageProps>().props;

    return (
        <RecordSelectEditor
            label="Owner"
            value={row.owner_id}
            options={members.map((member) => ({
                value: member.id,
                label: member.name,
            }))}
            none="Nobody"
            onSave={(ownerId) => saveLead(row, { owner_id: ownerId })}
            close={close}
        />
    );
}

function EmployeesEditor({ row, close }: EditorContext) {
    const { employeeOptions } = usePage<LeadPageProps>().props;

    return (
        <RecordSelectEditor
            label="Employees"
            value={row.employees}
            options={employeeOptions}
            none="Not known"
            onSave={(employees) => saveLead(row, { employees })}
            close={close}
        />
    );
}

function RevenueEditor({ row, close }: EditorContext) {
    return (
        <RecordTextEditor
            label="Annual revenue"
            type="number"
            inputMode="decimal"
            value={
                row.annual_revenue_in_cents === null
                    ? null
                    : row.annual_revenue_in_cents / 100
            }
            onSave={(value) =>
                saveLead(row, {
                    annual_revenue_in_cents:
                        value === null || value === ''
                            ? null
                            : Math.round(Number(value) * 100),
                })
            }
            close={close}
        />
    );
}

function Status({ statusId }: { statusId: string | null }) {
    return (
        <LeadChoice choices={useLeadStatuses(statusId)} choiceId={statusId} />
    );
}

function Source({ sourceId }: { sourceId: string | null }) {
    return (
        <LeadChoice choices={useLeadSources(sourceId)} choiceId={sourceId} />
    );
}

function Owner({ ownerId }: { ownerId: string | null }) {
    const { members } = usePage<LeadPageProps>().props;
    const name = members.find((member) => member.id === ownerId)?.name ?? null;

    return name ? (
        <span className="inline-flex min-w-0 items-center gap-1.5">
            <AssigneeAvatar name={name} />
            <span className="truncate">{name}</span>
        </span>
    ) : null;
}

function Employees({ value }: { value: string | null }) {
    const { employeeOptions } = usePage<LeadPageProps>().props;

    return (
        <span className="truncate">
            {employeeOptions.find((option) => option.value === value)?.label}
        </span>
    );
}

function PhonePill({ phone }: { phone: string | null }) {
    return phone ? (
        <RecordLinkPill href={`tel:${phone.replace(/[^\d+]/g, '')}`}>
            {phone}
        </RecordLinkPill>
    ) : null;
}

const builtInColumns = column.columns([
    column.accessor('name', {
        id: LEAD_IDENTIFIER_COLUMN,
        header: 'Name',
        size: 220,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: UserRound,
            editor: (context) => <NameEditor {...context} />,
        },
        cell: (info) => (
            <RecordChip
                name={info.getValue()}
                href={show.url(info.row.original.id)}
                isPerson={info.row.original.full_name !== ''}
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
    column.accessor('organization', {
        id: 'organization',
        header: 'Organisation',
        size: 184,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Building2,
            editor: textEditor('Organisation', 'organization'),
        },
        cell: (info) => <span className="truncate">{info.getValue()}</span>,
    }),
    column.accessor('email', {
        id: 'email',
        header: 'Email',
        size: 208,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Mail,
            editor: textEditor('Email', 'email', { inputMode: 'email' }),
        },
        cell: (info) =>
            info.getValue() ? (
                <RecordLinkPill href={`mailto:${info.getValue()}`}>
                    {info.getValue()}
                </RecordLinkPill>
            ) : null,
    }),
    column.accessor('mobile_phone', {
        id: 'mobile_phone',
        header: 'Mobile',
        size: 144,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Smartphone,
            editor: textEditor('Mobile', 'mobile_phone', {
                inputMode: 'tel',
                maxLength: 50,
            }),
        },
        cell: (info) => <PhonePill phone={info.getValue()} />,
    }),
    column.accessor('phone', {
        id: 'phone',
        header: 'Phone',
        size: 144,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Phone,
            editor: textEditor('Phone', 'phone', {
                inputMode: 'tel',
                maxLength: 50,
            }),
        },
        cell: (info) => <PhonePill phone={info.getValue()} />,
    }),
    column.accessor('job_title', {
        id: 'job_title',
        header: 'Job title',
        size: 168,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: BriefcaseBusiness,
            editor: textEditor('Job title', 'job_title', {
                placeholder: 'Operations manager',
            }),
        },
        cell: (info) => <span className="truncate">{info.getValue()}</span>,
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
    column.accessor('website', {
        id: 'website',
        header: 'Website',
        size: 184,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Globe,
            editor: textEditor('Website', 'website', {
                inputMode: 'url',
                placeholder: 'https://example.com',
            }),
        },
        cell: (info) =>
            info.getValue() ? (
                <RecordLinkPill href={info.getValue() ?? ''}>
                    {(info.getValue() ?? '').replace(/^https?:\/\//, '')}
                </RecordLinkPill>
            ) : null,
    }),
    column.accessor('employees', {
        id: 'employees',
        header: 'Employees',
        size: 120,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: UsersRound,
            editor: (context) => <EmployeesEditor {...context} />,
        },
        cell: (info) => <Employees value={info.getValue()} />,
    }),
    column.accessor('annual_revenue_in_cents', {
        id: 'annual_revenue',
        header: 'Annual revenue',
        size: 144,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: Coins,
            editor: (context) => <RevenueEditor {...context} />,
        },
        cell: (info) => (
            <span className="ml-auto tabular-nums">
                {formatCents(info.getValue())}
            </span>
        ),
    }),
    column.accessor('industry', {
        id: 'industry',
        header: 'Industry',
        size: 160,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Factory,
            editor: textEditor('Industry', 'industry'),
        },
        cell: (info) => <span className="truncate">{info.getValue()}</span>,
    }),
    column.accessor('marketing_status', {
        id: 'marketing',
        header: 'Marketing emails',
        size: 152,
        meta: {
            icon: MailCheck,
        },
        cell: (info) => (
            <MarketingStatusBadge status={info.getValue() ?? null} />
        ),
    }),
    column.accessor('email_score', {
        id: 'email_score',
        header: 'Email score',
        size: 120,
        meta: {
            icon: Flame,
        },
        cell: (info) => <EmailScore score={info.getValue() ?? 0} />,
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
 * Every column the lead table can show: the built-in ones, then one for
 * each of the team's custom fields, as `cf:<id>`.
 */
export function useLeadColumns(
    customFields: CustomField[],
): RecordTableColumn<LeadListItem>[] {
    return useMemo(
        () => [
            ...builtInColumns,
            ...recordCustomFieldColumns<LeadListItem>(
                customFields,
                (lead, customFieldValues, labels) =>
                    saveLead(
                        lead,
                        { custom_fields: customFieldValues },
                        {},
                        labels,
                    ),
            ),
        ],
        [customFields],
    );
}

/** What the lead list is narrowed and ordered by, as the server sent it. */
export type LeadListFilters = {
    /** The record table, or a board with a column per status. */
    view: 'table' | 'board';
    search: string | null;
    status: string | null;
    source: string | null;
    /** A member's id, or 'none' for leads nobody owns. */
    owner: string | null;
    /** 'only' for converted leads alone, 'all' for them too; else they are hidden. */
    converted: 'only' | 'all' | null;
    /** What they said about marketing emails, or 'none' for nothing. */
    marketing: 'subscribed' | 'unsubscribed' | 'none' | null;
    /** An email score of at least so much, or 'none' for no score. */
    score: string | null;
    /** Filters on custom fields, by field id. */
    custom_fields: Record<string, string>;
    sort: string;
    direction: 'asc' | 'desc';
};

/** What the lead list reloads when its search, filters or sort change. */
export const LEAD_LIST_RELOAD = ['leads', 'filters', 'segment'];

const YES_NO = [
    { value: '1', label: 'Yes' },
    { value: '0', label: 'No' },
];

/**
 * The view bar's filters and sort for the lead list, kept in the URL. A
 * sort equal to `initialSort` is left out of it.
 */
export function useLeadListView(
    filters: LeadListFilters,
    customFields: CustomField[],
    initialSort: DataTableSort,
): {
    recordFilters: RecordFilter[];
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    reset: () => void;
    isFiltered: boolean;
} {
    const { members } = usePage<LeadPageProps>().props;
    const statuses = useLeadStatuses(filters.status);
    const sources = useLeadSources(filters.source);
    const set = (changes: Record<string, string | null>) =>
        visitWithQuery(changes, { only: LEAD_LIST_RELOAD });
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
        {
            key: 'converted',
            label: 'Converted',
            icon: Handshake,
            value: filters.converted,
            choices: [
                { value: 'only', label: 'Converted only' },
                { value: 'all', label: 'Converted too' },
            ],
            onChange: (converted) => set({ converted }),
        },
        {
            key: 'marketing',
            label: 'Marketing emails',
            icon: MailCheck,
            value: filters.marketing,
            choices: MARKETING_FILTER_CHOICES,
            onChange: (marketing) => set({ marketing }),
        },
        {
            key: 'score',
            label: 'Email score',
            icon: Flame,
            value: filters.score,
            choices: EMAIL_SCORE_FILTER_CHOICES,
            onChange: (score) => set({ score }),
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
            owner: null,
            converted: null,
            marketing: null,
            score: null,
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
            filters.owner ||
            filters.converted ||
            filters.marketing ||
            filters.score ||
            Object.keys(filters.custom_fields).length > 0,
        ),
    };
}

/**
 * The leads as a record table. Cells are changed in place by those who may
 * update the lead, and the name's chip or ↗ opens the lead's page; the page
 * owns the columns, the sort and the filters so its view bar can share them.
 */
export default function LeadRecordTable({
    leads,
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
    leads: LeadListItem[];
    columns: RecordTableColumn<LeadListItem>[];
    prefs: RecordTablePrefs;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    filters: RecordFilter[];
    onAdd?: () => void;
    customizeHref?: string;
    /** How many leads match across every page. */
    total: number;
    calculationValues: RecordCalculationValues;
    className?: string;
}) {
    return (
        <RecordTable
            columns={columns}
            data={leads}
            getRowId={(lead) => lead.id}
            identifierColumn={LEAD_IDENTIFIER_COLUMN}
            prefs={prefs}
            sort={sort}
            onSortChange={onSortChange}
            filters={filters}
            rowLabel={(lead) => lead.name}
            onOpen={(lead) => router.visit(show.url(lead.id))}
            canEdit={(lead) => lead.can.update === true}
            onAdd={onAdd}
            customizeHref={customizeHref}
            total={total}
            calculationValues={calculationValues}
            empty={
                <p className="px-3 py-6 text-sm text-muted-foreground">
                    No leads match. Check the spelling, or clear a filter.
                </p>
            }
            className={className}
        />
    );
}
