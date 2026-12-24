import { router, useHttp, usePage } from '@inertiajs/react';
import {
    BriefcaseBusiness,
    Building2,
    Calendar,
    CalendarClock,
    Check,
    CircleUserRound,
    DoorOpen,
    Flame,
    History,
    Mail,
    MailCheck,
    Phone,
    Receipt,
    SlidersHorizontal,
    Smartphone,
    Star,
    UserRound,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import { isFilterableCustomField } from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import EmailScore, {
    EMAIL_SCORE_FILTER_CHOICES,
} from '@/components/email-preferences/email-score';
import {
    MARKETING_FILTER_CHOICES,
    MarketingStatusBadge,
} from '@/components/email-preferences/marketing-emails';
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
import SoftBadge from '@/components/soft-badge';
import {
    ChoiceTag,
    liveOrInUse,
    useChoice,
} from '@/components/tickets/ticket-meta';
import type { RecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { timeAgo } from '@/lib/format';
import { visitWithQuery } from '@/lib/query';
import { formOptions, patch } from '@/routes/contacts';
import { show as showCustomer } from '@/routes/customers';
import type {
    ContactListItem,
    CustomFieldValues,
    CustomField,
    CustomerOption,
    Paginated,
} from '@/types';

const column = recordTableColumns<ContactListItem>();

/** The column that names the contact: always first, never hidden. */
export const CONTACT_IDENTIFIER_COLUMN = 'name';

/** The columns a browser shows until someone picks their own. */
export const DEFAULT_CONTACT_COLUMNS = [
    'email',
    'customer',
    'position',
    'work_phone',
    'mobile_phone',
    'portal_access',
    'updated_at',
];

/** The footer shows how many contacts match until someone picks otherwise. */
export const DEFAULT_CONTACT_CALCULATIONS = { name: 'count_all' };

type EditorContext = RecordCellEditorContext<ContactListItem>;

/** The fields a cell of the table can change, as the server names them. */
type ContactChanges = Partial<
    Pick<
        ContactListItem,
        | 'first_name'
        | 'last_name'
        | 'customer_id'
        | 'email'
        | 'position'
        | 'work_phone'
        | 'mobile_phone'
        | 'is_primary'
        | 'receives_invoices'
        | 'contact_role_id'
        | 'portal_access'
    >
> & { custom_fields?: CustomFieldValues };

/**
 * Saves a change made in a cell. The list a page holds as `contacts` shows
 * it at once and goes back to what it was if the server turns it down.
 * `shown` is what the row shows that the server works out, such as the
 * full name or the company's name; `labels` names the records a changed
 * record link now points at.
 */
function saveContact(
    contact: ContactListItem,
    changes: ContactChanges,
    shown: Partial<ContactListItem> = {},
    labels: Record<string, string> = {},
): void {
    router
        .optimistic<{ contacts?: Paginated<ContactListItem> }>((props) =>
            props.contacts
                ? {
                      contacts: {
                          ...props.contacts,
                          data: props.contacts.data.map((row) =>
                              row.id === contact.id
                                  ? {
                                        ...row,
                                        ...changes,
                                        ...shown,
                                        custom_fields: {
                                            ...row.custom_fields,
                                            ...changes.custom_fields,
                                        },
                                        custom_field_labels: {
                                            ...row.custom_field_labels,
                                            ...labels,
                                        },
                                    }
                                  : row,
                          ),
                      },
                  }
                : {},
        )
        .patch(patch.url(contact.id), changes, {
            only: ['contacts'],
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
 * An editor for one of the contact's own lines of text.
 */
function textEditor(
    label: string,
    read: (contact: ContactListItem) => string | null,
    change: (value: string | null) => ContactChanges,
    options: Pick<
        Parameters<typeof RecordTextEditor>[0],
        'inputMode' | 'placeholder' | 'maxLength'
    > = {},
) {
    return ({ row, close }: EditorContext) => (
        <RecordTextEditor
            label={label}
            value={read(row)}
            onSave={(value) => saveContact(row, change(value))}
            close={close}
            {...options}
        />
    );
}

/**
 * The first and last name side by side, as Twenty edits a person's name.
 * A contact can't be left without a first name.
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

        const firstName = firstInput.current?.value.trim() ?? '';
        const lastName = lastInput.current?.value.trim() || null;

        if (
            isSaved &&
            firstName !== '' &&
            (firstName !== row.first_name || lastName !== row.last_name)
        ) {
            saveContact(
                row,
                { first_name: firstName, last_name: lastName },
                { full_name: [firstName, lastName].filter(Boolean).join(' ') },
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
                defaultValue={row.first_name}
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

/**
 * Moves the contact to another company. The team's companies are fetched as
 * the menu opens, so one added a moment ago is there.
 */
function CompanyEditor({ row, close }: EditorContext) {
    const [companies, setCompanies] = useState<CustomerOption[] | null>(null);
    const http = useHttp<
        Record<string, never>,
        { customers: CustomerOption[] }
    >();

    useEffect(() => {
        void http
            .get(formOptions.url())
            .then((response) => setCompanies(response.customers))
            .catch(() => setCompanies([]));

        return () => http.cancel();
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    return (
        <RecordSelectEditor
            label="Company"
            value={row.customer_id}
            options={(companies ?? []).map((company) => ({
                value: company.id,
                label: company.name,
            }))}
            isLoading={companies === null}
            onSave={(customerId) => {
                if (customerId) {
                    saveContact(
                        row,
                        { customer_id: customerId },
                        {
                            customer_name:
                                companies?.find(
                                    (company) => company.id === customerId,
                                )?.name ?? row.customer_name,
                        },
                    );
                }
            }}
            close={close}
        />
    );
}

function RoleEditor({ row, close }: EditorContext) {
    const roles = liveOrInUse(usePage().props.choices?.contact_role ?? [], [
        row.contact_role_id,
    ]);

    return (
        <RecordSelectEditor
            label="Portal role"
            value={row.contact_role_id}
            options={roles.map((role) => ({
                value: role.id,
                label: role.name,
                hue: role.hue,
            }))}
            none="None"
            onSave={(roleId) => saveContact(row, { contact_role_id: roleId })}
            close={close}
        />
    );
}

/**
 * A yes-or-no field of the contact, picked from Yes and No.
 */
function yesNoEditor(
    label: string,
    field: 'is_primary' | 'receives_invoices' | 'portal_access',
) {
    return ({ row, close }: EditorContext) => (
        <RecordSelectEditor
            label={label}
            value={row[field] ? 'yes' : 'no'}
            options={[
                { value: 'yes', label: 'Yes' },
                { value: 'no', label: 'No' },
            ]}
            onSave={(next) => saveContact(row, { [field]: next === 'yes' })}
            close={close}
        />
    );
}

function YesNo({ value }: { value: boolean }) {
    return value ? (
        <span className="inline-flex items-center gap-1">
            <Check className="size-3.5" />
            Yes
        </span>
    ) : (
        <span className="text-subtle-foreground">No</span>
    );
}

function ContactRole({ roleId }: { roleId: string | null }) {
    const role = useChoice('contact_role', roleId);

    return role ? (
        <ChoiceTag choice={role} className="text-soft-foreground" />
    ) : null;
}

function PhonePill({ phone }: { phone: string | null }) {
    return phone ? (
        <RecordLinkPill href={`tel:${phone.replace(/[^\d+]/g, '')}`}>
            {phone}
        </RecordLinkPill>
    ) : null;
}

/** What the page reloads to open or close a contact's sheet. */
export const OPEN_CONTACT_PROPS = ['opened', 'customFieldLabels'];

/**
 * The contact's name as a chip that opens their sheet over the page, keeping
 * its filters, sort and page.
 */
function ContactNameChip({
    name,
    contactId,
}: {
    name: string;
    contactId: string;
}) {
    const [path, query = ''] = usePage().url.split('?');
    const params = new URLSearchParams(query);
    params.set('contact', contactId);

    return (
        <RecordChip
            name={name}
            href={`${path}?${params}`}
            isPerson
            only={OPEN_CONTACT_PROPS}
        />
    );
}

const builtInColumns = column.columns([
    column.accessor('full_name', {
        id: CONTACT_IDENTIFIER_COLUMN,
        header: 'Name',
        size: 220,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: UserRound,
            editor: (context) => <NameEditor {...context} />,
        },
        cell: (info) => (
            <>
                <ContactNameChip
                    name={info.getValue()}
                    contactId={info.row.original.id}
                />
                {info.row.original.is_primary && (
                    <SoftBadge tone="primary" className="ml-1.5 shrink-0">
                        Primary
                    </SoftBadge>
                )}
            </>
        ),
    }),
    column.accessor('email', {
        id: 'email',
        header: 'Email',
        size: 208,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Mail,
            editor: textEditor(
                'Email',
                (contact) => contact.email,
                (email) => ({ email }),
                { inputMode: 'email', maxLength: 255 },
            ),
        },
        cell: (info) =>
            info.getValue() ? (
                <RecordLinkPill href={`mailto:${info.getValue()}`}>
                    {info.getValue()}
                </RecordLinkPill>
            ) : null,
    }),
    column.accessor('customer_name', {
        id: 'customer',
        header: 'Company',
        size: 184,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Building2,
            editor: (context) => <CompanyEditor {...context} />,
        },
        cell: (info) =>
            info.getValue() ? (
                <RecordChip
                    name={info.getValue() ?? ''}
                    href={showCustomer.url(info.row.original.customer_id)}
                />
            ) : null,
    }),
    column.accessor('position', {
        id: 'position',
        header: 'Position',
        size: 168,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: BriefcaseBusiness,
            editor: textEditor(
                'Position',
                (contact) => contact.position,
                (position) => ({ position }),
                { placeholder: 'Office manager', maxLength: 255 },
            ),
        },
        cell: (info) => <span className="truncate">{info.getValue()}</span>,
    }),
    column.accessor('work_phone', {
        id: 'work_phone',
        header: 'Work phone',
        size: 144,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Phone,
            editor: textEditor(
                'Work phone',
                (contact) => contact.work_phone,
                (workPhone) => ({ work_phone: workPhone }),
                { inputMode: 'tel', maxLength: 50 },
            ),
        },
        cell: (info) => <PhonePill phone={info.getValue()} />,
    }),
    column.accessor('mobile_phone', {
        id: 'mobile_phone',
        header: 'Mobile',
        size: 144,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Smartphone,
            editor: textEditor(
                'Mobile',
                (contact) => contact.mobile_phone,
                (mobilePhone) => ({ mobile_phone: mobilePhone }),
                { inputMode: 'tel', maxLength: 50 },
            ),
        },
        cell: (info) => <PhonePill phone={info.getValue()} />,
    }),
    column.accessor('is_primary', {
        id: 'is_primary',
        header: 'Primary contact',
        size: 136,
        enableSorting: true,
        meta: {
            calculate: 'boolean',
            icon: Star,
            editor: yesNoEditor('Primary contact', 'is_primary'),
        },
        cell: (info) => <YesNo value={info.getValue()} />,
    }),
    column.accessor('receives_invoices', {
        id: 'receives_invoices',
        header: 'Gets invoices',
        size: 128,
        enableSorting: true,
        meta: {
            calculate: 'boolean',
            icon: Receipt,
            editor: yesNoEditor('Gets invoices', 'receives_invoices'),
        },
        cell: (info) => <YesNo value={info.getValue()} />,
    }),
    column.accessor('contact_role_id', {
        id: 'role',
        header: 'Portal role',
        size: 136,
        meta: {
            calculate: 'text',
            icon: CircleUserRound,
            editor: (context) => <RoleEditor {...context} />,
        },
        cell: (info) => <ContactRole roleId={info.getValue()} />,
    }),
    column.accessor('portal_access', {
        id: 'portal_access',
        header: 'Portal access',
        size: 128,
        enableSorting: true,
        meta: {
            calculate: 'boolean',
            icon: DoorOpen,
            editor: yesNoEditor('Portal access', 'portal_access'),
        },
        cell: (info) => <YesNo value={info.getValue()} />,
    }),
    column.accessor('portal_last_seen_at', {
        id: 'portal_last_seen_at',
        header: 'Last in portal',
        size: 136,
        enableSorting: true,
        meta: {
            calculate: 'date',
            icon: History,
        },
        cell: (info) =>
            info.getValue() ? <span>{timeAgo(info.getValue())}</span> : null,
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
 * Every column the contact table can show: the built-in ones, then one for
 * each of the team's custom fields, as `cf:<id>`. A company's own Contacts
 * tab leaves out the company with `withoutCompany`.
 */
export function useContactColumns(
    customFields: CustomField[],
    withoutCompany = false,
): RecordTableColumn<ContactListItem>[] {
    return useMemo(
        () => [
            ...builtInColumns.filter(
                (builtIn) => !withoutCompany || builtIn.id !== 'customer',
            ),
            ...recordCustomFieldColumns<ContactListItem>(
                customFields,
                (contact, customFieldValues, labels) =>
                    saveContact(
                        contact,
                        { custom_fields: customFieldValues },
                        {},
                        labels,
                    ),
            ),
        ],
        [customFields, withoutCompany],
    );
}

/** What a contact list is narrowed and ordered by, as the server sent it. */
export type ContactListFilters = {
    search: string | null;
    role: string | null;
    /** '1' for primary contacts only, '0' for the others. */
    primary: string | null;
    /** '1' for those who may sign in to the portal, '0' for the others. */
    portal: string | null;
    /** What they said about marketing emails, or 'none' for nothing. */
    marketing: 'subscribed' | 'unsubscribed' | 'none' | null;
    /** An email score of at least so much, or 'none' for no score. */
    score: string | null;
    /** Filters on custom fields, by field id. */
    custom_fields: Record<string, string>;
    sort: string;
    direction: 'asc' | 'desc';
};

/** What a contact list reloads when its search, filters or sort change. */
export const CONTACT_LIST_RELOAD = ['contacts', 'filters', 'segment'];

const YES_NO = [
    { value: '1', label: 'Yes' },
    { value: '0', label: 'No' },
];

/**
 * The view bar's filters and sort for a contact list, kept in the URL. A
 * sort equal to `initialSort` is left out of it.
 */
export function useContactListView(
    filters: ContactListFilters,
    customFields: CustomField[],
    initialSort: DataTableSort,
): {
    recordFilters: RecordFilter[];
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    reset: () => void;
    isFiltered: boolean;
} {
    const { choices } = usePage().props;
    const roles = liveOrInUse(choices?.contact_role ?? [], [filters.role]);
    const set = (changes: Record<string, string | null>) =>
        visitWithQuery(changes, { only: CONTACT_LIST_RELOAD });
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
        ...(roles.length > 0
            ? [
                  {
                      key: 'role',
                      label: 'Portal role',
                      icon: CircleUserRound,
                      value: filters.role,
                      choices: roles.map((role) => ({
                          value: role.id,
                          label: role.name,
                          hue: role.hue,
                      })),
                      onChange: (role: string | null) => set({ role }),
                  },
              ]
            : []),
        {
            key: 'is_primary',
            label: 'Primary contact',
            icon: Star,
            value: filters.primary,
            choices: YES_NO,
            onChange: (primary) => set({ primary }),
        },
        {
            key: 'portal_access',
            label: 'Portal access',
            icon: DoorOpen,
            value: filters.portal,
            choices: YES_NO,
            onChange: (portal) => set({ portal }),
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
            role: null,
            primary: null,
            portal: null,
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
            filters.role ||
            filters.primary ||
            filters.portal ||
            filters.marketing ||
            filters.score ||
            Object.keys(filters.custom_fields).length > 0,
        ),
    };
}

/**
 * The contacts as a record table. Cells are changed in place by those who may
 * update the contact, and the name's chip or ↗ opens the contact's sheet over
 * the page; the page owns the columns, the sort and the filters so its view
 * bar can share them.
 */
export default function ContactRecordTable({
    contacts,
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
    contacts: ContactListItem[];
    columns: RecordTableColumn<ContactListItem>[];
    prefs: RecordTablePrefs;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    filters: RecordFilter[];
    onAdd?: () => void;
    customizeHref?: string;
    /** How many contacts match across every page. */
    total: number;
    calculationValues: RecordCalculationValues;
    className?: string;
}) {
    return (
        <RecordTable
            columns={columns}
            data={contacts}
            getRowId={(contact) => contact.id}
            identifierColumn={CONTACT_IDENTIFIER_COLUMN}
            prefs={prefs}
            sort={sort}
            onSortChange={onSortChange}
            filters={filters}
            rowLabel={(contact) => contact.full_name}
            onOpen={(contact) =>
                visitWithQuery(
                    { contact: contact.id },
                    { only: OPEN_CONTACT_PROPS, keepPage: true },
                )
            }
            canEdit={(contact) => contact.can.update === true}
            onAdd={onAdd}
            customizeHref={customizeHref}
            total={total}
            calculationValues={calculationValues}
            empty={
                <p className="px-3 py-6 text-sm text-muted-foreground">
                    No contacts match. Check the spelling, or clear a filter.
                </p>
            }
            className={className}
        />
    );
}
