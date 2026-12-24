import { Head, Link, usePage } from '@inertiajs/react';
import { Plus, Settings } from 'lucide-react';
import ContactRecordTable, {
    CONTACT_IDENTIFIER_COLUMN,
    CONTACT_LIST_RELOAD,
    DEFAULT_CONTACT_CALCULATIONS,
    DEFAULT_CONTACT_COLUMNS,
    OPEN_CONTACT_PROPS,
    useContactColumns,
    useContactListView,
} from '@/components/contacts/contact-record-table';
import type { ContactListFilters } from '@/components/contacts/contact-record-table';
import ContactSheet from '@/components/contacts/contact-sheet';
import type { OpenedContact } from '@/components/contacts/contact-sheet';
import { useCreateContact } from '@/components/contacts/create-contact-dialog';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import { segmentFilters } from '@/components/segments/save-segment-dialog';
import type { OpenedSegment } from '@/components/segments/save-segment-dialog';
import { useSegmentOptions } from '@/components/segments/segment-options';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { visitWithQuery } from '@/lib/query';
import { calculations as calculationsRoute, index } from '@/routes/contacts';
import { fields as objectFields } from '@/routes/custom-objects';
import type { ContactListItem, Paginated } from '@/types';

const INITIAL_SORT: DataTableSort = { column: 'name', direction: 'asc' };

export default function ContactsIndex({
    contacts,
    filters,
    opened,
    segment,
}: {
    contacts: Paginated<ContactListItem>;
    filters: ContactListFilters;
    /** The segment the list was opened from. */
    segment: OpenedSegment | null;
    /** The contact open in its sheet, from `?contact=`. */
    opened: OpenedContact | null;
}) {
    const { canManageCustomObjects } = usePage().props;
    const customFields = useCustomFields('contact');
    const columns = useContactColumns(customFields);
    const prefs = useRecordTablePrefs(
        'contacts.table',
        DEFAULT_CONTACT_COLUMNS,
        DEFAULT_CONTACT_CALCULATIONS,
    );
    const calculationValues = useRecordCalculations(
        calculationsRoute.url(),
        prefs.calculations,
        [CONTACT_IDENTIFIER_COLUMN, ...prefs.shown],
        contacts,
    );
    const { openCreateContact } = useCreateContact();
    const { recordFilters, sort, onSortChange, reset, isFiltered } =
        useContactListView(filters, customFields, INITIAL_SORT);
    const customizeHref = canManageCustomObjects
        ? objectFields.url('contact')
        : undefined;
    const segments = useSegmentOptions({
        target: 'contact',
        filters: segmentFilters(filters),
        segment,
    });

    return (
        <>
            <Head title="Contacts" />

            {contacts.total === 0 && !isFiltered ? (
                <div className="p-4 md:p-6">
                    <EmptyState
                        title="No contacts yet"
                        description="Add the people you deal with at each company, so you know who to call."
                        action={
                            <Button onClick={() => openCreateContact()}>
                                Add contact
                            </Button>
                        }
                    />
                </div>
            ) : (
                <div className="flex min-h-0 flex-[1_1_0px] flex-col">
                    <RecordViewBar
                        title={segments.title ?? 'All contacts'}
                        count={contacts.total}
                        search={{
                            value: filters.search,
                            placeholder: 'Search by name, email or company',
                            only: CONTACT_LIST_RELOAD,
                        }}
                        filters={recordFilters}
                        sort={{
                            value: sort,
                            initial: INITIAL_SORT,
                            onChange: onSortChange,
                        }}
                        fields={recordFields(columns)}
                        identifierColumn={CONTACT_IDENTIFIER_COLUMN}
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
                            <Button
                                size="sm"
                                onClick={() => openCreateContact()}
                            >
                                <Plus />
                                Add contact
                            </Button>
                        }
                    />
                    <ContactRecordTable
                        contacts={contacts.data}
                        columns={columns}
                        prefs={prefs}
                        sort={sort}
                        onSortChange={onSortChange}
                        filters={recordFilters}
                        onAdd={() => openCreateContact()}
                        customizeHref={customizeHref}
                        total={contacts.total}
                        calculationValues={calculationValues}
                        className="min-h-0"
                    />
                    <RecordTablePager page={contacts} only="contacts" />
                </div>
            )}
            {segments.dialog}
            {opened && (
                <ContactSheet
                    key={opened.contact.id}
                    opened={opened}
                    onClose={() =>
                        visitWithQuery(
                            { contact: null },
                            { only: OPEN_CONTACT_PROPS, keepPage: true },
                        )
                    }
                />
            )}
        </>
    );
}

ContactsIndex.layout = {
    breadcrumbs: [{ title: 'Contacts', href: index() }],
};
