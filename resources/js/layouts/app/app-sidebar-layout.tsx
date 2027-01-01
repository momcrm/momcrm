import { ConfirmIdentityProvider } from '@/components/auth/confirm-identity-dialog';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { CommandPaletteProvider } from '@/components/command-palette';
import SampleDataBanner from '@/components/sample-data-banner';
import SuspendedTeamBanner from '@/components/suspended-team-banner';
import { CreateContactProvider } from '@/components/contacts/create-contact-dialog';
import { CreateCustomerProvider } from '@/components/customers/create-customer-dialog';
import { CreateInvoiceProvider } from '@/components/invoices/create-invoice-dialog';
import { CreateTicketProvider } from '@/components/tickets/create-ticket-dialog';
import type { AppLayoutProps } from '@/types';

/**
 * The app around a page. A page whose columns scroll by themselves marks its
 * outermost element `data-fills-page` and makes it `min-h-0 flex-1`: it then
 * gets exactly the room left under the bar and any banners.
 */
export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <AppShell variant="sidebar">
            <CreateCustomerProvider>
                <CreateContactProvider>
                    <CreateTicketProvider>
                        <CreateInvoiceProvider>
                            <CommandPaletteProvider>
                                <AppSidebar />
                                <AppContent
                                    variant="sidebar"
                                    className="min-w-0 overflow-x-clip has-data-fills-page:h-svh"
                                >
                                    <AppSidebarHeader
                                        breadcrumbs={breadcrumbs}
                                    />
                                    <SuspendedTeamBanner />
                                    <SampleDataBanner />
                                    <ConfirmIdentityProvider>
                                        {children}
                                    </ConfirmIdentityProvider>
                                </AppContent>
                            </CommandPaletteProvider>
                        </CreateInvoiceProvider>
                    </CreateTicketProvider>
                </CreateContactProvider>
            </CreateCustomerProvider>
        </AppShell>
    );
}
