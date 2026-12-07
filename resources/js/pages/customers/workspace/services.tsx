import { Head, Link, usePage } from '@inertiajs/react';
import { Plus, Settings } from 'lucide-react';
import { useState } from 'react';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import { TabHeader } from '@/components/customers/workspace-tab';
import EmptyState from '@/components/empty-state';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import AddServiceDialog from '@/components/services/add-service-dialog';
import ServiceRecordTable, {
    DEFAULT_SERVICE_CALCULATIONS,
    DEFAULT_SERVICE_COLUMNS,
    SERVICE_IDENTIFIER_COLUMN,
    SERVICE_LIST_RELOAD,
    useServiceColumns,
    useServiceListView,
} from '@/components/services/service-record-table';
import type { ServiceListFilters } from '@/components/services/service-record-table';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { visitWithQuery } from '@/lib/query';
import { services as servicesTab } from '@/routes/customers';
import { fields as objectFields } from '@/routes/custom-objects';
import { calculations as calculationsRoute } from '@/routes/services';
import type {
    CustomerWorkspace,
    Option,
    Paginated,
    Rate,
    ServiceFormOptions,
    ServiceListItem,
} from '@/types';

/** The tab's columns: the Services page's, less the company. */
const DEFAULT_COLUMNS = DEFAULT_SERVICE_COLUMNS.filter(
    (columnId) => columnId !== 'customer',
);

export default function CustomerServices({
    workspace,
    services,
    filters,
    archivedCount,
    statuses,
    rates,
    serviceForm,
}: {
    workspace: CustomerWorkspace;
    services: Paginated<ServiceListItem>;
    filters: ServiceListFilters;
    archivedCount: number;
    statuses: Option[];
    rates: Rate[];
    serviceForm: ServiceFormOptions;
}) {
    const { customer } = workspace;
    useWorkspaceBreadcrumbs(customer, {
        title: 'Services',
        href: servicesTab(customer.id),
    });
    const [isAdding, setIsAdding] = useState(false);
    const add = () => setIsAdding(true);
    const { canManageCustomObjects } = usePage().props;
    const customFields = useCustomFields('service');
    const columns = useServiceColumns(customFields, true);
    const customizeHref = canManageCustomObjects
        ? objectFields.url('service')
        : undefined;
    const prefs = useRecordTablePrefs(
        'customer.services.table',
        DEFAULT_COLUMNS,
        DEFAULT_SERVICE_CALCULATIONS,
    );
    const calculationValues = useRecordCalculations(
        calculationsRoute.url({ query: { customer: customer.id } }),
        prefs.calculations,
        [SERVICE_IDENTIFIER_COLUMN, ...prefs.shown],
        services,
    );
    const {
        recordFilters,
        sort,
        initialSort,
        onSortChange,
        reset,
        isFiltered,
    } = useServiceListView(filters, statuses, rates, customFields);

    return (
        <>
            <Head title={`${customer.name} · Services`} />
            <TabHeader
                title="Services"
                description="What the company gets from you, so billing and support stay in step."
            />
            {services.total === 0 && !isFiltered ? (
                <EmptyState
                    title="No services yet"
                    description={`List what ${customer.name} gets from you, so billing and support stay in step.`}
                    action={
                        <div className="flex flex-col items-center gap-2">
                            <Button variant="outline" size="sm" onClick={add}>
                                <Plus />
                                Add service
                            </Button>
                            {archivedCount > 0 && (
                                <button
                                    type="button"
                                    onClick={() =>
                                        visitWithQuery(
                                            { status: 'archived' },
                                            { only: SERVICE_LIST_RELOAD },
                                        )
                                    }
                                    className="text-xs text-muted-foreground hover:text-foreground"
                                >
                                    Show {archivedCount} archived
                                </button>
                            )}
                        </div>
                    }
                />
            ) : (
                <div className="overflow-hidden rounded-lg border bg-background">
                    <RecordViewBar
                        title="All services"
                        count={services.total}
                        search={{
                            value: filters.search,
                            placeholder: 'Search by name or short name',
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
                        actions={
                            <Button size="sm" onClick={add}>
                                <Plus />
                                Add service
                            </Button>
                        }
                    />
                    <ServiceRecordTable
                        services={services.data}
                        columns={columns}
                        prefs={prefs}
                        sort={sort}
                        onSortChange={onSortChange}
                        filters={recordFilters}
                        onAdd={add}
                        customizeHref={customizeHref}
                        total={services.total}
                        calculationValues={calculationValues}
                    />
                    <RecordTablePager page={services} only="services" />
                </div>
            )}
            <AddServiceDialog
                customer={{ id: customer.id, name: customer.name }}
                options={serviceForm}
                open={isAdding}
                onOpenChange={setIsAdding}
            />
        </>
    );
}
