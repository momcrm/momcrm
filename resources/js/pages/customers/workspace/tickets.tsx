import { Head } from '@inertiajs/react';
import { TabHeader } from '@/components/customers/workspace-tab';
import EmptyState from '@/components/empty-state';
import { useCreateTicket } from '@/components/tickets/create-ticket-dialog';
import TicketViews from '@/components/tickets/ticket-views';
import { Button } from '@/components/ui/button';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { tickets as ticketsTab } from '@/routes/customers';
import type {
    CustomerWorkspace,
    Paginated,
    TicketDrawerData,
    TicketFilters,
    TicketListItem,
    TicketPickerOptions,
} from '@/types';

/**
 * The tickets page's views, limited to one customer's tickets.
 */
export default function CustomerTickets({
    workspace,
    ...views
}: {
    workspace: CustomerWorkspace;
    tickets: Paginated<TicketListItem>;
    filters: TicketFilters;
    favoriteTicketIds: string[];
    options: TicketPickerOptions;
    drawer: TicketDrawerData | null;
}) {
    const { customer } = workspace;
    const { openCreateTicket } = useCreateTicket();
    useWorkspaceBreadcrumbs(customer, {
        title: 'Tickets',
        href: ticketsTab(customer.id),
    });
    const openTicket = (
        <Button
            variant="outline"
            size="sm"
            onClick={() => openCreateTicket({ customerId: customer.id })}
        >
            Open ticket
        </Button>
    );

    return (
        <>
            <Head title={`${customer.name} · Tickets`} />
            <TabHeader title="Tickets" action={openTicket} />

            {/* The views pad themselves to the page's gutter; pull them back
                out so they line up with the tab's title. */}
            <div className="-mx-4 border-t md:-mx-6">
                <TicketViews
                    {...views}
                    emptyState={
                        <EmptyState
                            title="Nothing in the queue"
                            description={`Open a ticket for every request or job for ${customer.name}.`}
                            action={openTicket}
                        />
                    }
                />
            </div>
        </>
    );
}
