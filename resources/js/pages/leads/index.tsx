import { Head, Link, usePage } from '@inertiajs/react';
import { Kanban, Plus, Settings, Table2 } from 'lucide-react';
import { useState } from 'react';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import CreateLeadDialog from '@/components/leads/create-lead-dialog';
import LeadBoard from '@/components/leads/lead-board';
import { LostReasonProvider } from '@/components/lost-reason-dialog';
import LeadRecordTable, {
    DEFAULT_LEAD_CALCULATIONS,
    DEFAULT_LEAD_COLUMNS,
    LEAD_IDENTIFIER_COLUMN,
    LEAD_LIST_RELOAD,
    useLeadColumns,
    useLeadListView,
} from '@/components/leads/lead-record-table';
import type { LeadListFilters } from '@/components/leads/lead-record-table';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import type { RecordView } from '@/components/record-table/record-view-bar';
import { segmentFilters } from '@/components/segments/save-segment-dialog';
import type { OpenedSegment } from '@/components/segments/save-segment-dialog';
import { useSegmentOptions } from '@/components/segments/segment-options';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { visitWithQuery } from '@/lib/query';
import { fields as objectFields } from '@/routes/custom-objects';
import { calculations as calculationsRoute, index } from '@/routes/leads';
import type {
    Abilities,
    CustomerOption,
    LeadListItem,
    Option,
    Paginated,
} from '@/types';

const INITIAL_SORT: DataTableSort = { column: 'created_at', direction: 'desc' };

const VIEWS: RecordView[] = [
    { value: 'table', label: 'All leads', icon: Table2, kind: 'table' },
    { value: 'board', label: 'Board', icon: Kanban, kind: 'board' },
];

export default function LeadsIndex(props: {
    leads: Paginated<LeadListItem>;
    filters: LeadListFilters;
    members: CustomerOption[];
    employeeOptions: Option[];
    /** The segment the list was opened from. */
    segment: OpenedSegment | null;
    can: Abilities;
}) {
    return (
        <LostReasonProvider>
            <Leads {...props} />
        </LostReasonProvider>
    );
}

function Leads({
    leads,
    filters,
    members,
    employeeOptions,
    segment,
    can,
}: {
    leads: Paginated<LeadListItem>;
    filters: LeadListFilters;
    members: CustomerOption[];
    employeeOptions: Option[];
    segment: OpenedSegment | null;
    can: Abilities;
}) {
    const { canManageCustomObjects } = usePage().props;
    const customFields = useCustomFields('lead');
    const columns = useLeadColumns(customFields);
    const prefs = useRecordTablePrefs(
        'leads.table',
        DEFAULT_LEAD_COLUMNS,
        DEFAULT_LEAD_CALCULATIONS,
    );
    const isBoard = filters.view === 'board';
    const calculationValues = useRecordCalculations(
        calculationsRoute.url(),
        prefs.calculations,
        isBoard ? [] : [LEAD_IDENTIFIER_COLUMN, ...prefs.shown],
        leads,
    );
    const { recordFilters, sort, onSortChange, reset, isFiltered } =
        useLeadListView(filters, customFields, INITIAL_SORT);
    const segments = useSegmentOptions({
        target: 'lead',
        filters: segmentFilters(filters),
        segment,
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
        ? objectFields.url('lead')
        : undefined;

    return (
        <>
            <Head title="Leads" />

            {leads.total === 0 && !isFiltered ? (
                <div className="p-4 md:p-6">
                    <EmptyState
                        title="No leads yet"
                        description="Add the people and organisations who might buy from you, then work them through your statuses until they become a deal."
                        action={
                            openCreate && (
                                <Button onClick={openCreate}>Add lead</Button>
                            )
                        }
                    />
                </div>
            ) : (
                <div className="flex min-h-0 flex-[1_1_0px] flex-col">
                    <RecordViewBar
                        title={segments.title ?? 'All leads'}
                        views={{
                            value: filters.view,
                            options: VIEWS.map((view) =>
                                view.kind === 'table' && segments.title
                                    ? { ...view, label: segments.title }
                                    : view,
                            ),
                            onChange: (view) =>
                                visitWithQuery(
                                    { view: view === 'board' ? view : null },
                                    { only: LEAD_LIST_RELOAD },
                                ),
                        }}
                        count={leads.total}
                        search={{
                            value: filters.search,
                            placeholder:
                                'Search by name, email or organisation',
                            only: LEAD_LIST_RELOAD,
                        }}
                        filters={recordFilters}
                        sort={{
                            value: sort,
                            initial: INITIAL_SORT,
                            onChange: onSortChange,
                        }}
                        fields={recordFields(columns)}
                        identifierColumn={LEAD_IDENTIFIER_COLUMN}
                        prefs={prefs}
                        onReset={reset}
                        options={
                            <>
                                {segments.items}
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
                            openCreate && (
                                <Button size="sm" onClick={openCreate}>
                                    <Plus />
                                    Add lead
                                </Button>
                            )
                        }
                    />
                    {isBoard ? (
                        <LeadBoard
                            leads={leads.data}
                            members={members}
                            onAdd={canCreate ? openCreateIn : undefined}
                        />
                    ) : (
                        <>
                            <LeadRecordTable
                                leads={leads.data}
                                columns={columns}
                                prefs={prefs}
                                sort={sort}
                                onSortChange={onSortChange}
                                filters={recordFilters}
                                onAdd={openCreate}
                                customizeHref={customizeHref}
                                total={leads.total}
                                calculationValues={calculationValues}
                                className="min-h-0"
                            />
                            <RecordTablePager page={leads} only="leads" />
                        </>
                    )}
                </div>
            )}

            {segments.dialog}

            <CreateLeadDialog
                open={isCreating}
                onOpenChange={setIsCreating}
                members={members}
                employeeOptions={employeeOptions}
                statusId={createStatusId}
            />
        </>
    );
}

LeadsIndex.layout = {
    breadcrumbs: [{ title: 'Leads', href: index() }],
};
