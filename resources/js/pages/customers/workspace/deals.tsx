import { Head, Link, usePage } from '@inertiajs/react';
import { Kanban, Plus, Settings, Table2 } from 'lucide-react';
import { useState } from 'react';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import { TabHeader } from '@/components/customers/workspace-tab';
import type { DataTableSort } from '@/components/data-table';
import CreateDealDialog from '@/components/deals/create-deal-dialog';
import DealBoard from '@/components/deals/deal-board';
import DealRecordTable, {
    DEFAULT_DEAL_CALCULATIONS,
    DEFAULT_DEAL_COLUMNS,
    DEAL_IDENTIFIER_COLUMN,
    DEAL_LIST_RELOAD,
    useDealColumns,
    useDealListView,
} from '@/components/deals/deal-record-table';
import type { DealListFilters } from '@/components/deals/deal-record-table';
import EmptyState from '@/components/empty-state';
import { LostReasonProvider } from '@/components/lost-reason-dialog';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import type { RecordView } from '@/components/record-table/record-view-bar';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { visitWithQuery } from '@/lib/query';
import { fields as objectFields } from '@/routes/custom-objects';
import { deals as dealsTab } from '@/routes/customers';
import { calculations as calculationsRoute } from '@/routes/deals';
import type {
    Abilities,
    CustomerOption,
    CustomerWorkspace,
    DealListItem,
    Option,
    Paginated,
} from '@/types';

const INITIAL_SORT: DataTableSort = { column: 'created_at', direction: 'desc' };

const VIEWS: RecordView[] = [
    { value: 'table', label: 'All deals', icon: Table2, kind: 'table' },
    { value: 'board', label: 'Board', icon: Kanban, kind: 'board' },
];

/** The tab's columns: the Deals page's, less the company. */
const DEFAULT_COLUMNS = DEFAULT_DEAL_COLUMNS.filter(
    (columnId) => columnId !== 'customer',
);

type Props = {
    workspace: CustomerWorkspace;
    deals: Paginated<DealListItem>;
    filters: DealListFilters;
    members: CustomerOption[];
    customers: CustomerOption[];
    contacts: CustomerOption[];
    currencies: Option[];
    can: Abilities;
};

export default function CustomerDeals(props: Props) {
    return (
        <LostReasonProvider>
            <Deals {...props} />
        </LostReasonProvider>
    );
}

/**
 * The company's deals, as the Deals page shows them: a record table or a
 * board. New deals start with this company.
 */
function Deals({
    workspace,
    deals,
    filters,
    members,
    customers,
    contacts,
    currencies,
    can,
}: Props) {
    const { customer } = workspace;
    useWorkspaceBreadcrumbs(customer, {
        title: 'Deals',
        href: dealsTab(customer.id),
    });
    const { canManageCustomObjects } = usePage().props;
    const customFields = useCustomFields('deal');
    const columns = useDealColumns(customFields);
    const prefs = useRecordTablePrefs(
        'customer.deals.table',
        DEFAULT_COLUMNS,
        DEFAULT_DEAL_CALCULATIONS,
    );
    const isBoard = filters.view === 'board';
    const calculationValues = useRecordCalculations(
        calculationsRoute.url({ query: { customer: customer.id } }),
        prefs.calculations,
        isBoard ? [] : [DEAL_IDENTIFIER_COLUMN, ...prefs.shown],
        deals,
    );
    const { recordFilters, sort, onSortChange, reset, isFiltered } =
        useDealListView(filters, customFields, INITIAL_SORT, {
            isForCustomer: true,
        });
    const [isCreating, setIsCreating] = useState(false);
    const [createStatusId, setCreateStatusId] = useState<string | null>(null);
    const canCreate = can.create === true;
    const openCreateIn = (statusId: string | null) => {
        setCreateStatusId(statusId);
        setIsCreating(true);
    };
    const openCreate = canCreate ? () => openCreateIn(null) : undefined;
    const customizeHref = canManageCustomObjects
        ? objectFields.url('deal')
        : undefined;

    return (
        <>
            <Head title={`${customer.name} · Deals`} />
            <TabHeader
                title="Deals"
                description="The sales you are working towards with the company, and those won or lost."
            />
            {deals.total === 0 && !isFiltered ? (
                <EmptyState
                    title="No deals yet"
                    description={`Add a sale you are working towards with ${customer.name}, then move it through your stages until it is won or lost.`}
                    action={
                        openCreate && (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={openCreate}
                            >
                                <Plus />
                                Add deal
                            </Button>
                        )
                    }
                />
            ) : (
                <div className="flex flex-col overflow-hidden rounded-lg border bg-background">
                    <RecordViewBar
                        title="All deals"
                        views={{
                            value: filters.view,
                            options: VIEWS,
                            onChange: (view) =>
                                visitWithQuery(
                                    { view: view === 'board' ? view : null },
                                    { only: DEAL_LIST_RELOAD },
                                ),
                        }}
                        count={deals.total}
                        search={{
                            value: filters.search,
                            placeholder: 'Search by name or contact',
                            only: DEAL_LIST_RELOAD,
                        }}
                        filters={recordFilters}
                        sort={{
                            value: sort,
                            initial: INITIAL_SORT,
                            onChange: onSortChange,
                        }}
                        fields={recordFields(columns)}
                        identifierColumn={DEAL_IDENTIFIER_COLUMN}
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
                            openCreate && (
                                <Button size="sm" onClick={openCreate}>
                                    <Plus />
                                    Add deal
                                </Button>
                            )
                        }
                    />
                    {isBoard ? (
                        <DealBoard
                            deals={deals.data}
                            members={members}
                            onAdd={canCreate ? openCreateIn : undefined}
                        />
                    ) : (
                        <>
                            <DealRecordTable
                                deals={deals.data}
                                columns={columns}
                                prefs={prefs}
                                sort={sort}
                                onSortChange={onSortChange}
                                filters={recordFilters}
                                onAdd={openCreate}
                                customizeHref={customizeHref}
                                total={deals.total}
                                calculationValues={calculationValues}
                            />
                            <RecordTablePager page={deals} only="deals" />
                        </>
                    )}
                </div>
            )}

            <CreateDealDialog
                open={isCreating}
                onOpenChange={setIsCreating}
                members={members}
                customers={customers}
                contacts={contacts}
                currencies={currencies}
                statusId={createStatusId}
                customerId={customer.id}
            />
        </>
    );
}
