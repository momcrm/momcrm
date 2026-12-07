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
import { TabHeader } from '@/components/customers/workspace-tab';
import type { DataTableSort } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { visitWithQuery } from '@/lib/query';
import { calculations as calculationsRoute } from '@/routes/contacts';
import { contacts as contactsTab } from '@/routes/customers';
import { fields as objectFields } from '@/routes/custom-objects';
import type { ContactListItem, CustomerWorkspace, Paginated } from '@/types';

/** The main contact first, then by name. */
const INITIAL_SORT: DataTableSort = { column: 'is_primary', direction: 'desc' };

/** The tab's columns: the Contacts page's, less the company. */
const DEFAULT_COLUMNS = DEFAULT_CONTACT_COLUMNS.filter(
    (columnId) => columnId !== 'customer',
);

export default function CustomerContacts({
    workspace,
    contacts,
    filters,
    opened,
}: {
    workspace: CustomerWorkspace;
    contacts: Paginated<ContactListItem>;
    filters: ContactListFilters;
    /** The contact open in its sheet, from `?contact=`. */
    opened: OpenedContact | null;
}) {
    const { customer } = workspace;
    useWorkspaceBreadcrumbs(customer, {
        title: 'Contacts',
        href: contactsTab(customer.id),
    });
    const { canManageCustomObjects } = usePage().props;
    const customFields = useCustomFields('contact');
    const columns = useContactColumns(customFields, true);
    const prefs = useRecordTablePrefs(
        'customer.contacts.table',
        DEFAULT_COLUMNS,
        DEFAULT_CONTACT_CALCULATIONS,
    );
    const calculationValues = useRecordCalculations(
        calculationsRoute.url({ query: { customer: customer.id } }),
        prefs.calculations,
        [CONTACT_IDENTIFIER_COLUMN, ...prefs.shown],
        contacts,
    );
    const { openCreateContact } = useCreateContact();
    const add = () => openCreateContact({ customerId: customer.id });
    const { recordFilters, sort, onSortChange, reset, isFiltered } =
        useContactListView(filters, customFields, INITIAL_SORT);
    const customizeHref = canManageCustomObjects
        ? objectFields.url('contact')
        : undefined;

    return (
        <>
            <Head title={`${customer.name} · Contacts`} />
            <TabHeader
                title="Contacts"
                description="The people you deal with. The main contact is listed first."
            />
            {contacts.total === 0 && !isFiltered ? (
                <EmptyState
                    title="No contacts yet"
                    description="Add the people you deal with at this company, so you know who to call."
                    action={
                        <Button variant="outline" size="sm" onClick={add}>
                            Add contact
                        </Button>
                    }
                />
            ) : (
                <div className="overflow-hidden rounded-lg border bg-background">
                    <RecordViewBar
                        title="All contacts"
                        count={contacts.total}
                        search={{
                            value: filters.search,
                            placeholder: 'Search by name or email',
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
                        onAdd={add}
                        customizeHref={customizeHref}
                        total={contacts.total}
                        calculationValues={calculationValues}
                    />
                    <RecordTablePager page={contacts} only="contacts" />
                </div>
            )}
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
