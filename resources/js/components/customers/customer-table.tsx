import { router } from '@inertiajs/react';
import {
    Building2,
    Calendar,
    CalendarClock,
    CircleDollarSign,
    CircleDot,
    Hash,
    Landmark,
    Layers,
    Link2,
    Mail,
    Phone,
    Receipt,
    ScanText,
    Shapes,
    SquareCheck,
    Tag,
    Tags,
    Type,
    UsersRound,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useId, useMemo, useRef } from 'react';
import { toast } from 'sonner';
import { isSortableCustomField } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import RecordPicker from '@/components/custom-fields/record-picker';
import {
    BillingTypeBadge,
    billingTypeLabels,
    useCustomerTypes,
} from '@/components/customers/customer-meta';
import type { DataTableSort } from '@/components/data-table';
import {
    RecordChip,
    RecordLinkPill,
} from '@/components/record-table/record-cells';
import {
    RecordMultiSelectEditor,
    RecordSelectEditor,
    RecordTextEditor,
} from '@/components/record-table/record-editors';
import type {
    RecordCalculationValues,
    RecordColumnKind,
} from '@/components/record-table/record-calculations';
import type { RecordCellEditorContext } from '@/components/record-table/record-editors';
import RecordTable, {
    recordTableColumns,
} from '@/components/record-table/record-table';
import type {
    RecordFilter,
    RecordTableColumn,
} from '@/components/record-table/record-table';
import SoftBadge from '@/components/soft-badge';
import StatusPill from '@/components/status-pill';
import { TAX_ID_LABELS } from '@/components/tax-id-inputs';
import type { TicketSelection } from '@/components/tickets/ticket-bulk';
import { ChoiceTag, useChoice } from '@/components/tickets/ticket-meta';
import type { RecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { timeAgo } from '@/lib/format';
import { formatCents } from '@/lib/money';
import { patch, show } from '@/routes/customers';
import type {
    CustomField,
    CustomFieldType,
    CustomFieldValue,
    CustomFieldValues,
    CustomerBillingType,
    CustomerListItem,
    Paginated,
} from '@/types';

const column = recordTableColumns<CustomerListItem>();

/** The column that names the company: always first, never hidden. */
export const CUSTOMER_IDENTIFIER_COLUMN = 'name';

/** The columns a browser shows until someone picks their own. */
export const DEFAULT_CUSTOMER_COLUMNS = [
    'prefix',
    'type',
    'billing_type',
    'services_count',
    'balance',
    'credit',
    'status',
    'updated_at',
];

/** How a custom field's column is calculated in the footer, where not as text. */
const calculatedKinds: Partial<Record<CustomFieldType, RecordColumnKind>> = {
    number: 'number',
    date: 'date',
    checkbox: 'boolean',
};

/** The footer shows how many companies match until someone picks otherwise. */
export const DEFAULT_CUSTOMER_CALCULATIONS = { name: 'count_all' };

const customFieldIcons: Record<CustomFieldType, LucideIcon> = {
    text: Type,
    number: Hash,
    date: Calendar,
    checkbox: SquareCheck,
    select: Tag,
    multi_select: Tags,
    relation: Link2,
};

type EditorContext = RecordCellEditorContext<CustomerListItem>;

/** The fields a cell of the table can change, as the server names them. */
type CustomerChanges = Partial<
    Pick<
        CustomerListItem,
        | 'name'
        | 'prefix'
        | 'type_id'
        | 'billing_type'
        | 'status'
        | 'email'
        | 'phone'
        | 'website'
        | 'tax_id'
        | 'tax_id_label'
    >
> & { custom_fields?: CustomFieldValues };

/**
 * Saves a change made in a cell. The list a page holds as `customers` shows
 * it at once and goes back to what it was if the server turns it down.
 * `labels` names the records a changed record link now points at.
 */
function saveCustomer(
    customer: CustomerListItem,
    changes: CustomerChanges,
    labels: Record<string, string> = {},
): void {
    router
        .optimistic<{ customers?: Paginated<CustomerListItem> }>((props) =>
            props.customers
                ? {
                      customers: {
                          ...props.customers,
                          data: props.customers.data.map((row) =>
                              row.id === customer.id
                                  ? {
                                        ...row,
                                        ...changes,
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
        .patch(patch.url(customer.id), changes, {
            only: ['customers'],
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
 * An editor for one of the company's own lines of text.
 */
function textEditor(
    label: string,
    read: (customer: CustomerListItem) => string | null,
    change: (value: string | null) => CustomerChanges,
    options: Pick<
        Parameters<typeof RecordTextEditor>[0],
        'inputMode' | 'placeholder' | 'maxLength' | 'isRequired' | 'normalise'
    > = {},
) {
    return ({ row, close }: EditorContext) => (
        <RecordTextEditor
            label={label}
            value={read(row)}
            onSave={(value) => saveCustomer(row, change(value))}
            close={close}
            {...options}
        />
    );
}

function CustomerTypeEditor({ row, close }: EditorContext) {
    const types = useCustomerTypes(row.type_id);

    return (
        <RecordSelectEditor
            label="Type"
            value={row.type_id}
            options={types.map((type) => ({
                value: type.id,
                label: type.name,
                hue: type.hue,
            }))}
            none="None"
            onSave={(typeId) => saveCustomer(row, { type_id: typeId })}
            close={close}
        />
    );
}

/**
 * The tax ID with what it is called before it, as the edit form has them:
 * one can't be saved without the other.
 */
function TaxIdEditor({ row, close }: EditorContext) {
    const listId = useId();
    const labelInput = useRef<HTMLInputElement>(null);
    const idInput = useRef<HTMLInputElement>(null);
    const isDone = useRef(false);

    const finish = (isSaved: boolean, then?: 'focus') => {
        if (isDone.current) {
            return;
        }

        isDone.current = true;

        if (isSaved) {
            const taxId = idInput.current?.value.trim() || null;
            const taxIdLabel = labelInput.current?.value.trim() || null;

            if (taxId !== row.tax_id || taxIdLabel !== row.tax_id_label) {
                saveCustomer(row, { tax_id: taxId, tax_id_label: taxIdLabel });
            }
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
            className="absolute top-0 left-0 flex h-[calc(100%+1px)] w-[calc(100%+1px)] min-w-64 rounded-[4px] border border-primary bg-background text-[13px] shadow-md"
        >
            <input
                ref={labelInput}
                autoFocus={!row.tax_id_label}
                list={listId}
                defaultValue={row.tax_id_label ?? ''}
                placeholder="ABN"
                maxLength={20}
                aria-label="What the tax ID is called"
                className="w-20 shrink-0 border-r bg-transparent px-2 outline-none placeholder:text-subtle-foreground"
            />
            <datalist id={listId}>
                {TAX_ID_LABELS.map((label) => (
                    <option key={label} value={label} />
                ))}
            </datalist>
            <input
                ref={idInput}
                autoFocus={Boolean(row.tax_id_label)}
                defaultValue={row.tax_id ?? ''}
                placeholder="12 345 678 901"
                maxLength={50}
                aria-label="Tax ID"
                className="min-w-0 flex-1 bg-transparent px-2 outline-none placeholder:text-subtle-foreground"
            />
        </div>
    );
}

/**
 * What edits a custom field's cell, by the field's type.
 */
function customFieldEditor(field: CustomField) {
    const save = (
        customer: CustomerListItem,
        value: CustomFieldValue,
        labels?: Record<string, string>,
    ) =>
        saveCustomer(
            customer,
            { custom_fields: { [field.id]: value } },
            labels,
        );
    const options = field.options.map((option) => ({
        value: option.id,
        label: option.name,
        hue: option.hue,
    }));

    return ({ row, close }: EditorContext) => {
        const value = row.custom_fields[field.id];

        switch (field.type) {
            case 'text':
            case 'number':
            case 'date':
                return (
                    <RecordTextEditor
                        label={field.name}
                        type={field.type}
                        value={
                            typeof value === 'string' ||
                            typeof value === 'number'
                                ? value
                                : null
                        }
                        maxLength={field.type === 'text' ? 1000 : undefined}
                        onSave={(next) => save(row, next)}
                        close={close}
                    />
                );

            case 'checkbox':
                return (
                    <RecordSelectEditor
                        label={field.name}
                        value={value === true ? 'yes' : 'no'}
                        options={[
                            { value: 'yes', label: 'Yes' },
                            { value: 'no', label: 'No' },
                        ]}
                        onSave={(next) =>
                            save(row, next === 'yes' ? true : null)
                        }
                        close={close}
                    />
                );

            case 'select':
                return (
                    <RecordSelectEditor
                        label={field.name}
                        value={typeof value === 'string' ? value : null}
                        options={options}
                        none="None"
                        onSave={(next) => save(row, next)}
                        close={close}
                    />
                );

            case 'multi_select':
                return (
                    <RecordMultiSelectEditor
                        label={field.name}
                        value={Array.isArray(value) ? value : []}
                        options={options}
                        onSave={(next) =>
                            save(row, next.length > 0 ? next : null)
                        }
                        close={close}
                    />
                );

            case 'relation':
                return (
                    <RecordPicker
                        field={field}
                        value={typeof value === 'string' ? value : null}
                        label={
                            typeof value === 'string'
                                ? row.custom_field_labels?.[value]
                                : undefined
                        }
                        defaultOpen
                        modal={false}
                        onChange={(next, label) =>
                            save(
                                row,
                                next,
                                next && label ? { [next]: label } : undefined,
                            )
                        }
                        onClose={() => close()}
                        className="absolute inset-0 opacity-0"
                    />
                );
        }
    };
}

function CustomerType({ typeId }: { typeId: string | null }) {
    const type = useChoice('customer_type', typeId);

    return type ? (
        <ChoiceTag choice={type} className="text-soft-foreground" />
    ) : null;
}

const builtInColumns = column.columns([
    column.accessor('name', {
        id: CUSTOMER_IDENTIFIER_COLUMN,
        header: 'Name',
        size: 240,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Building2,
            editor: textEditor(
                'Name',
                (customer) => customer.name,
                (name) => (name === null ? {} : { name }),
                { maxLength: 255, isRequired: true },
            ),
        },
        cell: (info) => (
            <>
                <RecordChip
                    name={info.getValue()}
                    href={show.url(info.row.original.id)}
                />
                {info.row.original.is_sample && (
                    <SoftBadge tone="neutral" className="ml-1.5 shrink-0">
                        Sample
                    </SoftBadge>
                )}
            </>
        ),
    }),
    column.accessor('number', {
        id: 'number',
        header: 'Number',
        size: 96,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: Hash,
            align: 'right',
        },
        cell: (info) => (
            <span className="text-muted-foreground tabular-nums">
                {info.getValue()}
            </span>
        ),
    }),
    column.accessor('prefix', {
        id: 'prefix',
        header: 'Prefix',
        size: 96,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: ScanText,
            editor: textEditor(
                'Prefix',
                (customer) => customer.prefix,
                (prefix) => ({ prefix }),
                {
                    placeholder: 'ACME',
                    maxLength: 8,
                    normalise: (text) => text.toUpperCase(),
                },
            ),
        },
        cell: (info) => (
            <span className="truncate font-mono text-xs text-soft-foreground">
                {info.getValue()}
            </span>
        ),
    }),
    column.accessor('type_id', {
        id: 'type',
        header: 'Type',
        size: 136,
        meta: {
            calculate: 'text',
            icon: Shapes,
            editor: (context) => <CustomerTypeEditor {...context} />,
        },
        cell: (info) => <CustomerType typeId={info.getValue()} />,
    }),
    column.accessor('billing_type', {
        id: 'billing_type',
        header: 'Billing',
        size: 112,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: Receipt,
            editor: ({ row, close }) => (
                <RecordSelectEditor
                    label="Billing"
                    value={row.billing_type}
                    options={Object.entries(billingTypeLabels).map(
                        ([value, label]) => ({ value, label }),
                    )}
                    onSave={(billingType) =>
                        saveCustomer(row, {
                            billing_type: billingType as CustomerBillingType,
                        })
                    }
                    close={close}
                />
            ),
        },
        cell: (info) => <BillingTypeBadge billingType={info.getValue()} />,
    }),
    column.accessor('services_count', {
        id: 'services_count',
        header: 'Services',
        size: 104,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: Layers,
            align: 'right',
        },
        cell: (info) => <span className="tabular-nums">{info.getValue()}</span>,
    }),
    column.accessor('contacts_count', {
        id: 'contacts_count',
        header: 'Contacts',
        size: 104,
        enableSorting: true,
        meta: {
            calculate: 'number',
            icon: UsersRound,
            align: 'right',
        },
        cell: (info) => <span className="tabular-nums">{info.getValue()}</span>,
    }),
    column.accessor('balance_in_cents', {
        id: 'balance',
        header: 'Balance due',
        size: 128,
        meta: { icon: CircleDollarSign, align: 'right' },
        cell: (info) =>
            info.getValue() === 0 ? null : (
                <span className="font-medium tabular-nums">
                    {formatCents(info.getValue(), info.row.original.currency)}
                </span>
            ),
    }),
    column.accessor('credit_in_cents', {
        id: 'credit',
        header: 'Credit',
        size: 104,
        meta: { icon: Wallet, align: 'right' },
        cell: (info) =>
            info.getValue() > 0 ? (
                <span className="text-muted-foreground tabular-nums">
                    {formatCents(info.getValue(), info.row.original.currency)}
                </span>
            ) : null,
    }),
    column.accessor('status', {
        id: 'status',
        header: 'Status',
        size: 104,
        enableSorting: true,
        meta: {
            calculate: 'text',
            icon: CircleDot,
            editor: ({ row, close }) => (
                <RecordSelectEditor
                    label="Status"
                    value={row.status}
                    options={[
                        { value: 'active', label: 'Active' },
                        { value: 'inactive', label: 'Inactive' },
                    ]}
                    onSave={(status) =>
                        saveCustomer(row, {
                            status: status === 'inactive' ? status : 'active',
                        })
                    }
                    close={close}
                />
            ),
        },
        cell: (info) => (
            <StatusPill
                tone={info.getValue() === 'active' ? 'success' : 'neutral'}
            >
                {info.getValue() === 'active' ? 'Active' : 'Inactive'}
            </StatusPill>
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
                (customer) => customer.email,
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
    column.accessor('phone', {
        id: 'phone',
        header: 'Phone',
        size: 144,
        meta: {
            calculate: 'text',
            icon: Phone,
            editor: textEditor(
                'Phone',
                (customer) => customer.phone,
                (phone) => ({ phone }),
                { inputMode: 'tel', maxLength: 50 },
            ),
        },
        cell: (info) =>
            info.getValue() ? (
                <RecordLinkPill
                    href={`tel:${(info.getValue() ?? '').replace(/[^\d+]/g, '')}`}
                >
                    {info.getValue()}
                </RecordLinkPill>
            ) : null,
    }),
    column.accessor('website', {
        id: 'website',
        header: 'Website',
        size: 176,
        meta: {
            calculate: 'text',
            icon: Link2,
            editor: textEditor(
                'Website',
                (customer) => customer.website,
                (website) => ({ website }),
                {
                    inputMode: 'url',
                    placeholder: 'https://',
                    maxLength: 255,
                    normalise: (text) =>
                        text === '' || /^https?:\/\//i.test(text)
                            ? text
                            : `https://${text}`,
                },
            ),
        },
        cell: (info) => {
            const website = info.getValue();

            return website ? (
                <RecordLinkPill
                    href={
                        /^https?:\/\//i.test(website)
                            ? website
                            : `https://${website}`
                    }
                >
                    {website.replace(/^https?:\/\//i, '').replace(/\/$/, '')}
                </RecordLinkPill>
            ) : null;
        },
    }),
    column.accessor('tax_id', {
        id: 'tax_id',
        header: 'Tax ID',
        size: 168,
        meta: {
            calculate: 'text',
            icon: Landmark,
            editor: (context) => <TaxIdEditor {...context} />,
        },
        cell: (info) =>
            info.getValue() ? (
                <span className="truncate">
                    {info.row.original.tax_id_label && (
                        <span className="text-subtle-foreground">
                            {info.row.original.tax_id_label}{' '}
                        </span>
                    )}
                    {info.getValue()}
                </span>
            ) : null,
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
 * Every column the company table can show: the built-in ones, then one for
 * each of the team's custom fields, as `cf:<id>`.
 */
export function useCustomerColumns(
    customFields: CustomField[],
): RecordTableColumn<CustomerListItem>[] {
    return useMemo(
        () => [
            ...builtInColumns,
            ...column.columns(
                customFields.map((field) =>
                    column.accessor(
                        (customer) => customer.custom_fields[field.id],
                        {
                            id: `cf:${field.id}`,
                            header: field.name,
                            size: 152,
                            enableSorting: isSortableCustomField(field),
                            meta: {
                                calculate:
                                    calculatedKinds[field.type] ?? 'text',
                                icon: customFieldIcons[field.type],
                                editor: customFieldEditor(field),
                            },
                            cell: (info) =>
                                hasCustomFieldValue(field, info.getValue()) ? (
                                    <span className="truncate">
                                        <CustomFieldValueView
                                            field={field}
                                            value={info.getValue()}
                                            labels={
                                                info.row.original
                                                    .custom_field_labels
                                            }
                                        />
                                    </span>
                                ) : null,
                        },
                    ),
                ),
            ),
        ],
        [customFields],
    );
}

/**
 * The companies as a record table. Cells are changed in place by those who
 * may update the company, and the name's chip or ↗ opens it; the page owns the
 * columns, the sort and the filters so its view bar can share them.
 */
export default function CustomerTable({
    customers,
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
    customers: CustomerListItem[];
    columns: RecordTableColumn<CustomerListItem>[];
    prefs: RecordTablePrefs;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    filters: RecordFilter[];
    /** Adds a checkbox column for picking companies for a bulk change. */
    selection?: TicketSelection;
    onAdd?: () => void;
    customizeHref?: string;
    /** How many companies match across every page. */
    total: number;
    calculationValues: RecordCalculationValues;
    className?: string;
}) {
    return (
        <RecordTable
            columns={columns}
            data={customers}
            getRowId={(customer) => customer.id}
            identifierColumn={CUSTOMER_IDENTIFIER_COLUMN}
            prefs={prefs}
            sort={sort}
            onSortChange={onSortChange}
            filters={filters}
            selection={selection}
            rowLabel={(customer) => customer.name}
            onOpen={(customer) => router.visit(show.url(customer.id))}
            canEdit={(customer) => customer.can.update === true}
            onAdd={onAdd}
            customizeHref={customizeHref}
            total={total}
            calculationValues={calculationValues}
            empty={
                <p className="px-3 py-6 text-sm text-muted-foreground">
                    No companies match. Check the spelling, or clear a filter.
                </p>
            }
            className={className}
        />
    );
}
