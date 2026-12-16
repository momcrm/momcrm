import { Head, Link, usePage } from '@inertiajs/react';
import {
    CircleDot,
    Plus,
    Receipt,
    Settings,
    Shapes,
    SlidersHorizontal,
    Upload,
} from 'lucide-react';
import {
    isFilterableCustomField,
    useCustomFields,
} from '@/components/custom-fields/custom-field-input';
import { useCreateCustomer } from '@/components/customers/create-customer-dialog';
import { CustomerBulkBar } from '@/components/customers/customer-bulk';
import {
    billingTypeLabels,
    useCustomerTypes,
} from '@/components/customers/customer-meta';
import CustomerTable, {
    CUSTOMER_IDENTIFIER_COLUMN,
    DEFAULT_CUSTOMER_CALCULATIONS,
    DEFAULT_CUSTOMER_COLUMNS,
    useCustomerColumns,
} from '@/components/customers/customer-table';
import type { DataTableSort } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import type { RecordFilter } from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import { useTicketSelection } from '@/components/tickets/ticket-bulk';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { visitWithQuery } from '@/lib/query';
import { fields as objectFields } from '@/routes/custom-objects';
import {
    calculations as calculationsRoute,
    importMethod as importRoute,
    index,
} from '@/routes/customers';
import type {
    CustomerBillingType,
    CustomerListItem,
    Option,
    Paginated,
} from '@/types';

type Filters = {
    search: string | null;
    type: string | null;
    billing: CustomerBillingType | null;
    status: string | null;
    /** Filters on custom fields, by field id. */
    custom_fields: Record<string, string>;
    sort: string;
    direction: 'asc' | 'desc';
};

const RELOAD = ['customers', 'filters'];

const INITIAL_SORT: DataTableSort = { column: 'name', direction: 'asc' };

export default function CustomersIndex({
    customers,
    filters,
    billingTypes,
    statuses,
    can,
}: {
    customers: Paginated<CustomerListItem>;
    filters: Filters;
    billingTypes: Option[];
    statuses: Option[];
    /** Whether the person may import companies from a CSV. */
    can: { import: boolean };
}) {
    const { canManageCustomObjects } = usePage().props;
    const types = useCustomerTypes(filters.type);
    const selection = useTicketSelection(
        customers.data.map((customer) => customer.id),
    );
    const customFields = useCustomFields('customer');
    const columns = useCustomerColumns(customFields);
    const prefs = useRecordTablePrefs(
        'customers.table',
        DEFAULT_CUSTOMER_COLUMNS,
        DEFAULT_CUSTOMER_CALCULATIONS,
    );
    const calculationValues = useRecordCalculations(
        calculationsRoute.url(),
        prefs.calculations,
        [CUSTOMER_IDENTIFIER_COLUMN, ...prefs.shown],
        customers,
    );
    const { openCreateCustomer } = useCreateCustomer();
    const isFiltered = Boolean(
        filters.search ||
        filters.type ||
        filters.billing ||
        filters.status ||
        Object.keys(filters.custom_fields).length > 0,
    );
    const set = (changes: Record<string, string | null>) =>
        visitWithQuery(changes, { only: RELOAD });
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
    const customizeHref = canManageCustomObjects
        ? objectFields.url('customer')
        : undefined;

    const recordFilters: RecordFilter[] = [
        ...(types.length > 0
            ? [
                  {
                      key: 'type',
                      label: 'Type',
                      icon: Shapes,
                      value: filters.type,
                      choices: types.map((type) => ({
                          value: type.id,
                          label: type.name,
                          hue: type.hue,
                      })),
                      onChange: (type: string | null) => set({ type }),
                  },
              ]
            : []),
        {
            key: 'billing_type',
            label: 'Billing',
            icon: Receipt,
            value: filters.billing,
            choices: billingTypes.map((billingType) => ({
                value: billingType.value,
                label: billingTypeLabels[
                    billingType.value as CustomerBillingType
                ],
            })),
            onChange: (billing) => set({ billing }),
        },
        {
            key: 'status',
            label: 'Status',
            icon: CircleDot,
            value: filters.status,
            choices: statuses,
            onChange: (status) => set({ status }),
        },
        ...customFields.filter(isFilterableCustomField).map((field) => ({
            key: `cf:${field.id}`,
            label: field.name,
            icon: SlidersHorizontal,
            value: filters.custom_fields[field.id] ?? null,
            choices:
                field.type === 'checkbox'
                    ? [
                          { value: '1', label: 'Yes' },
                          { value: '0', label: 'No' },
                      ]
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
            type: null,
            billing: null,
            status: null,
            sort: null,
            direction: null,
            ...Object.fromEntries(
                Object.keys(filters.custom_fields).map((id) => [
                    `cf[${id}]`,
                    null,
                ]),
            ),
        });

    return (
        <>
            <Head title="Companies" />

            {customers.total === 0 && !isFiltered ? (
                <div className="p-4 md:p-6">
                    <EmptyState
                        title="No companies yet"
                        description="Add the businesses and people you work for. Contacts, sites and tickets all hang off a company."
                        action={
                            <div className="flex items-center gap-1.5">
                                {can.import && (
                                    <Button variant="outline" asChild>
                                        <Link href={importRoute()}>Import</Link>
                                    </Button>
                                )}
                                <Button onClick={() => openCreateCustomer()}>
                                    Add company
                                </Button>
                            </div>
                        }
                    />
                </div>
            ) : (
                <div className="flex min-h-0 flex-[1_1_0px] flex-col">
                    <RecordViewBar
                        title="All companies"
                        count={customers.total}
                        search={{
                            value: filters.search,
                            placeholder: 'Search by name, prefix or email',
                            only: RELOAD,
                        }}
                        filters={recordFilters}
                        sort={{
                            value: sort,
                            initial: INITIAL_SORT,
                            onChange: onSortChange,
                        }}
                        fields={recordFields(columns)}
                        identifierColumn={CUSTOMER_IDENTIFIER_COLUMN}
                        prefs={prefs}
                        onReset={reset}
                        options={
                            <>
                                {can.import && (
                                    <DropdownMenuItem asChild>
                                        <Link href={importRoute()}>
                                            <Upload />
                                            Import companies
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                                {customizeHref && (
                                    <DropdownMenuItem asChild>
                                        <Link href={customizeHref}>
                                            <Settings />
                                            Customize fields
                                        </Link>
                                    </DropdownMenuItem>
                                )}
                            </>
                        }
                        actions={
                            <Button
                                size="sm"
                                onClick={() => openCreateCustomer()}
                            >
                                <Plus />
                                Add company
                            </Button>
                        }
                    />
                    <CustomerTable
                        customers={customers.data}
                        columns={columns}
                        prefs={prefs}
                        sort={sort}
                        onSortChange={onSortChange}
                        filters={recordFilters}
                        selection={selection}
                        onAdd={() => openCreateCustomer()}
                        customizeHref={customizeHref}
                        total={customers.total}
                        calculationValues={calculationValues}
                        className="min-h-0"
                    />
                    <RecordTablePager page={customers} only="customers" />
                    <CustomerBulkBar
                        selection={selection}
                        billingTypes={billingTypes}
                        statuses={statuses}
                    />
                </div>
            )}
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Companies', href: index() }],
};
