import type { Auth } from '@/types/auth';
import type { GettingStarted } from '@/types/onboarding';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            /** Whether a guest may make an account without an invitation. */
            canSignUp?: boolean;
            /** On the pages for signing in, when a link to them named a team. */
            signInBrand?: import('./portal').SignInBrand | null;
            sidebarOpen: boolean;
            hasSampleData?: boolean;
            /** What to do about the current team being suspended, if anything. */
            suspendedTeamAction?: { label: string; href: string } | null;
            /** Settings pages added by installed packages. */
            settingsNavigation?: {
                section: string;
                title: string;
                href: string;
                icon?: string;
            }[];
            canRemoveSampleData?: boolean;
            canManageAccessRules?: boolean;
            canManageAttendance?: boolean;
            canManageBankFeeds?: boolean;
            canManageBilling?: boolean;
            canManageConnectors?: boolean;
            canManageCustomFields?: boolean;
            canManageCustomObjects?: boolean;
            canManageEmail?: boolean;
            canManageEnvironment?: boolean;
            /** The newer MomCRM release that is out; only ever set for platform admins. */
            availableUpdate?: string | null;
            canManageRates?: boolean;
            canManageSidebar?: boolean;
            canManageWorkflow?: boolean;
            sidebarCounts?: {
                openTickets: number;
                myOpenTickets: number;
                unreadNotifications: number;
                unreadMessages: number;
                favorites: import('./crm').SidebarFavorite[];
                projects: import('./crm').SidebarProject[];
                groups: {
                    id: string;
                    name: string;
                    hue: number | null;
                    icon: string | null;
                }[];
                objects: import('./crm').CustomObject[];
            } | null;
            /** The order of the current team's sidebar. */
            sidebarLayout?: import('./navigation').SidebarLayout | null;
            /** Whether the signed-in staff member's email can also sign in to a customer portal. */
            canOpenPortal?: boolean;
            gettingStarted?: GettingStarted | null;
            choices?: Record<
                import('./crm').ChoiceList,
                import('./crm').Choice[]
            > | null;
            customFields?: Record<
                import('./crm').CustomFieldTarget,
                import('./crm').CustomField[]
            > | null;
            /** Whether the signed-in member is clocked in, for the header clock. */
            attendanceClock?: import('./attendance').AttendanceClock | null;
            /** The signed-in contact, on customer portal pages only. */
            portal?: import('./portal').PortalShared | null;
            [key: string]: unknown;
        };
    }
}
