import {
    Activity,
    Archive,
    Banknote,
    BookOpen,
    Building2,
    CalendarDays,
    CircleUser,
    Clock,
    FolderKanban,
    GanttChart,
    Handshake,
    Home,
    Inbox,
    Landmark,
    LayoutDashboard,
    ListFilter,
    Palette,
    Receipt,
    Send,
    Server,
    Settings,
    Star,
    Target,
    Ticket,
    Users,
    UsersRound,
    Workflow,
} from 'lucide-react';
import { index as attendanceIndex } from '@/routes/attendance';
import {
    activity,
    archive,
    calendar,
    dashboard,
    designSystem,
    inbox,
    members,
    overview,
    timeline,
} from '@/routes';
import { index as articlesIndex } from '@/routes/articles';
import { index as bankFeedsIndex } from '@/routes/bank-feeds';
import { index as contactsIndex } from '@/routes/contacts';
import { index as dealsIndex } from '@/routes/deals';
import { index as leadsIndex } from '@/routes/leads';
import { index as broadcastsIndex } from '@/routes/broadcasts';
import { index as sequencesIndex } from '@/routes/sequences';
import { index as customersIndex } from '@/routes/customers';
import { index as favoritesIndex } from '@/routes/favorites';
import { index as invoicesIndex } from '@/routes/invoices';
import { index as paymentsIndex } from '@/routes/payments';
import { edit as profileEdit } from '@/routes/profile';
import { index as projectsIndex } from '@/routes/projects';
import { index as segmentsIndex } from '@/routes/segments';
import { index as servicesIndex } from '@/routes/services';
import { mine as myTickets, index as ticketsIndex } from '@/routes/tickets';
import type { NavItem, SidebarLinkKey } from '@/types';

export type NavSection = {
    /** Shown above the items; the first section has none. */
    title?: string;
    items: NavItem[];
};

export type SidebarCounts = {
    openTickets: number;
    myOpenTickets: number;
    unreadNotifications: number;
    unreadMessages: number;
};

/**
 * Every place the sidebar, the command palette and the "G then key" shortcuts can
 * take you, grouped the way the sidebar shows them by default. The team can
 * reorder the sidebar; the palette keeps this order.
 */
export function workspaceNavigation(
    counts?: SidebarCounts | null,
): NavSection[] {
    return [
        {
            items: [
                {
                    key: 'home',
                    title: 'Home',
                    href: dashboard(),
                    icon: Home,
                    shortcut: 'h',
                },
                {
                    key: 'inbox',
                    title: 'Inbox',
                    href: inbox(),
                    icon: Inbox,
                    badge: counts
                        ? counts.unreadNotifications + counts.unreadMessages
                        : undefined,
                    highlightBadge: true,
                    shortcut: 'i',
                },
                {
                    key: 'my-tickets',
                    title: 'My tickets',
                    href: myTickets(),
                    icon: CircleUser,
                    badge: counts?.myOpenTickets,
                    shortcut: 'm',
                },
            ],
        },
        {
            title: 'Workspace',
            items: [
                {
                    key: 'overview',
                    title: 'Overview',
                    href: overview(),
                    icon: LayoutDashboard,
                    shortcut: 'w',
                },
                {
                    key: 'projects',
                    title: 'Projects',
                    href: projectsIndex(),
                    icon: FolderKanban,
                    shortcut: 'p',
                },
                {
                    key: 'tickets',
                    title: 'Tickets',
                    href: ticketsIndex(),
                    icon: Ticket,
                    badge: counts?.openTickets,
                    shortcut: 't',
                },
                {
                    key: 'calendar',
                    title: 'Calendar',
                    href: calendar(),
                    icon: CalendarDays,
                    shortcut: 'l',
                },
                {
                    key: 'timeline',
                    title: 'Timeline',
                    href: timeline(),
                    icon: GanttChart,
                    shortcut: 'r',
                },
                {
                    key: 'knowledge-base',
                    title: 'Knowledge base',
                    href: articlesIndex(),
                    icon: BookOpen,
                    shortcut: 'n',
                },
                {
                    key: 'attendance',
                    title: 'Attendance',
                    href: attendanceIndex(),
                    icon: Clock,
                },
                {
                    key: 'members',
                    title: 'Members',
                    href: members(),
                    icon: UsersRound,
                    shortcut: 'u',
                },
            ],
        },
        {
            title: 'CRM',
            items: [
                {
                    key: 'customers',
                    title: 'Companies',
                    href: customersIndex(),
                    icon: Building2,
                    shortcut: 'c',
                },
                {
                    key: 'contacts',
                    title: 'Contacts',
                    href: contactsIndex(),
                    icon: Users,
                    shortcut: 'o',
                },
                {
                    key: 'leads',
                    title: 'Leads',
                    href: leadsIndex(),
                    icon: Target,
                },
                {
                    key: 'deals',
                    title: 'Deals',
                    href: dealsIndex(),
                    icon: Handshake,
                },
                {
                    key: 'segments',
                    title: 'Segments',
                    href: segmentsIndex(),
                    icon: ListFilter,
                },
                {
                    key: 'broadcasts',
                    title: 'Broadcasts',
                    href: broadcastsIndex(),
                    icon: Send,
                },
                {
                    key: 'sequences',
                    title: 'Sequences',
                    href: sequencesIndex(),
                    icon: Workflow,
                },
                {
                    key: 'services',
                    title: 'Services',
                    href: servicesIndex(),
                    icon: Server,
                    shortcut: 'e',
                },
            ],
        },
        {
            title: 'Billing',
            items: [
                {
                    key: 'invoices',
                    title: 'Invoices',
                    href: invoicesIndex(),
                    icon: Receipt,
                    shortcut: 'v',
                },
                {
                    key: 'payments',
                    title: 'Payments',
                    href: paymentsIndex(),
                    icon: Banknote,
                    shortcut: 'b',
                },
                {
                    key: 'bank-feeds',
                    title: 'Bank feeds',
                    href: bankFeedsIndex(),
                    icon: Landmark,
                    shortcut: 'k',
                },
            ],
        },
    ];
}

/**
 * The links the team's sidebar places, by key.
 */
export function sidebarLinks(
    counts?: SidebarCounts | null,
): Map<SidebarLinkKey, NavItem> {
    return new Map(
        workspaceNavigation(counts)
            .flatMap((section) => section.items)
            .flatMap((item) => (item.key ? [[item.key, item] as const] : [])),
    );
}

/**
 * The way into Settings, at the foot of the sidebar.
 */
export function settingsDestination(): NavItem {
    return {
        title: 'Settings',
        href: profileEdit(),
        icon: Settings,
        shortcut: 's',
    };
}

/**
 * Destinations outside the sidebar's sections that the command palette and the
 * "G then key" shortcuts also reach. Activity is a tab of the Overview, the
 * Archive is opened from the Tickets and Projects pages, and Favorites from
 * the heading of the sidebar's Favorites section.
 */
export function footerNavigation(): NavItem[] {
    return [
        {
            title: 'Favorites',
            href: favoritesIndex(),
            icon: Star,
            shortcut: 'f',
        },
        {
            title: 'Activity',
            href: activity(),
            icon: Activity,
            shortcut: 'y',
        },
        {
            title: 'Archive',
            href: archive(),
            icon: Archive,
            shortcut: 'a',
        },
        {
            title: 'Design system',
            href: designSystem(),
            icon: Palette,
            shortcut: 'd',
        },
        settingsDestination(),
    ];
}

/**
 * Every destination with a keyboard shortcut, flattened.
 */
export function shortcutDestinations(): NavItem[] {
    return [
        ...workspaceNavigation().flatMap((section) => section.items),
        ...footerNavigation(),
    ].filter((item) => item.shortcut);
}
