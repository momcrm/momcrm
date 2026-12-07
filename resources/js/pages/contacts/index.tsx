import { Head, Link, usePage } from '@inertiajs/react';
import {
    CircleUserRound,
    DoorOpen,
    Plus,
    Settings,
    SlidersHorizontal,
    Star,
} from 'lucide-react';
import ContactRecordTable, {
    CONTACT_IDENTIFIER_COLUMN,
    DEFAULT_CONTACT_CALCULATIONS,
    DEFAULT_CONTACT_COLUMNS,
    OPEN_CONTACT_PROPS,
    useContactColumns,
} from '@/components/contacts/contact-record-table';
import ContactSheet from '@/components/contacts/contact-sheet';
import type { OpenedContact } from '@/components/contacts/contact-sheet';
import { useCreateContact } from '@/components/contacts/create-contact-dialog';
import {
    isFilterableCustomField,
    useCustomFields,
} from '@/components/custom-fields/custom-field-input';
import type { DataTableSort } from '@/components/data-table';
import EmptyState from '@/components/empty-state';
import { useRecordCalculations } from '@/components/record-table/record-calculations';
import {
    recordFields,
    RecordTablePager,
} from '@/components/record-table/record-table';
import type { RecordFilter } from '@/components/record-table/record-table';
import RecordViewBar from '@/components/record-table/record-view-bar';
import { liveOrInUse } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { useRecordTablePrefs } from '@/hooks/use-record-table-prefs';
import { visitWithQuery } from '@/lib/query';
import { calculations as calculationsRoute, index } from '@/routes/contacts';
import { fields as objectFields } from '@/routes/custom-objects';
import type { ContactListItem, Paginated } from '@/types';

type Filters = {
    search: string | null;
    role: string | null;
    /** '1' for primary contacts only, '0' for the others. */
    primary: string | null;
    /** '1' for those who may sign in to the portal, '0' for the others. */
    portal: string | null;
    /** Filters on custom fields, by field id. */
    custom_fields: Record<string, string>;
    sort: string;
    direction: 'asc' | 'desc';
};

const RELOAD = ['contacts', 'filters'];

const INITIAL_SORT: DataTableSort = { column: 'name', direction: 'asc' };

const YES_NO = [
    { value: '1', label: 'Yes' },
    { value: '0', label: 'No' },
];

export default function ContactsIndex({
    contacts,
    filters,
    opened,
}: {
    contacts: Paginated<ContactListItem>;
    filters: Filters;
    /** The contact open in its sheet, from `?contact=`. */
    opened: OpenedContact | null;
}) {
    const { canManageCustomObjects, choices } = usePage().props;
    const roles = liveOrInUse(choices?.contact_role ?? [], [filters.role]);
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
    const isFiltered = Boolean(
        filters.search ||
        filters.role ||
        filters.primary ||
        filters.portal ||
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
        ? objectFields.url('contact')
        : undefined;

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
                        title="All contacts"
                        count={contacts.total}
                        search={{
                            value: filters.search,
                            placeholder: 'Search by name, email or company',
                            only: RELOAD,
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
