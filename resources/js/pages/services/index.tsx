import { Head, Link, usePage } from '@inertiajs/react';
import { Settings } from 'lucide-react';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import EmptyState from '@/components/empty-state';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import { ServiceBulkBar } from '@/components/services/service-bulk';
import ServiceRecordTable, {
    DEFAULT_SERVICE_CALCULATIONS,
    DEFAULT_SERVICE_COLUMNS,
    SERVICE_IDENTIFIER_COLUMN,
    SERVICE_LIST_RELOAD,
    useServiceColumns,
    useServiceListView,
} from '@/components/services/service-record-table';
import type { ServiceListFilters } from '@/components/services/service-record-table';
import { useTicketSelection } from '@/components/tickets/ticket-bulk';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { fields as objectFields } from '@/routes/custom-objects';
import { calculations as calculationsRoute, index } from '@/routes/services';
import type {
    CustomerOption,
    Option,
    Paginated,
    Rate,
    ServiceListItem,
} from '@/types';

export default function ServicesIndex({
    services,
    filters,
    statuses,
    rates,
    customers,
    billingPeriods,
}: {
    services: Paginated<ServiceListItem>;
    filters: ServiceListFilters;
    statuses: Option[];
    rates: Rate[];
    customers: CustomerOption[];
    billingPeriods: number[];
}) {
    const { canManageCustomObjects } = usePage().props;
    const customFields = useCustomFields('service');
    const columns = useServiceColumns(customFields);
    const prefs = useRecordTablePrefs(
        'services.table',
        DEFAULT_SERVICE_COLUMNS,
        DEFAULT_SERVICE_CALCULATIONS,
    );
    const calculationValues = useRecordCalculations(
        calculationsRoute.url(),
        prefs.calculations,
        [SERVICE_IDENTIFIER_COLUMN, ...prefs.shown],
        services,
    );
    const selection = useTicketSelection(
        services.data.map((service) => service.id),
    );
    const {
        recordFilters,
        sort,
        initialSort,
        onSortChange,
        reset,
        isFiltered,
    } = useServiceListView(filters, statuses, rates, customFields, customers);
    const customizeHref = canManageCustomObjects
        ? objectFields.url('service')
        : undefined;

    return (
        <>
            <Head title="Services" />

            {services.total === 0 && !isFiltered ? (
                <div className="p-4 md:p-6">
                    <EmptyState
                        title="No services yet"
                        description="Open a company and add what it gets from you, priced from one of your rates."
                    />
                </div>
            ) : (
                <div className="flex min-h-0 flex-[1_1_0px] flex-col">
                    <RecordViewBar
                        title="All services"
                        count={services.total}
                        search={{
                            value: filters.search,
                            placeholder:
                                'Search by name, short name or company',
                            only: SERVICE_LIST_RELOAD,
                        }}
                        filters={recordFilters}
                        sort={{
                            value: sort,
                            initial: initialSort,
                            onChange: onSortChange,
                        }}
                        fields={recordFields(columns)}
                        identifierColumn={SERVICE_IDENTIFIER_COLUMN}
                        prefs={prefs}
                        onReset={reset}
                        options={
                            customizeHref && (
                                <DropdownMenuItem asChild>
                                    <Link href={customizeHref}>
                                        <Settings />
                                        Customize fields
                                    </Link>
                                </DropdownMenuItem>
                            )
                        }
                    />
                    <ServiceRecordTable
                        services={services.data}
                        columns={columns}
                        prefs={prefs}
                        sort={sort}
                        onSortChange={onSortChange}
                        filters={recordFilters}
                        selection={selection}
                        customizeHref={customizeHref}
                        total={services.total}
                        calculationValues={calculationValues}
                        className="min-h-0"
                    />
                    <RecordTablePager page={services} only="services" />
                    <ServiceBulkBar
                        selection={selection}
                        rates={rates}
                        billingPeriods={billingPeriods}
                        showsArchived={filters.status === 'archived'}
                    />
                </div>
            )}
        </>
    );
}

ServicesIndex.layout = {
    breadcrumbs: [{ title: 'Services', href: index() }],
};
