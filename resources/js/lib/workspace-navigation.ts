import {
    Activity,
    Archive,
    Banknote,
    BookOpen,
    CalendarDays,
    Clock,
    GanttChart,
    Inbox,
    Landmark,
    LayoutDashboard,
    UsersRound,
    Building2,
    CircleUser,
    FolderKanban,
    Home,
    Star,
    Palette,
    Receipt,
    Server,
    Settings,
    Ticket,
    Users,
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
import { index as customersIndex } from '@/routes/customers';
import { index as favoritesIndex } from '@/routes/favorites';
import { index as invoicesIndex } from '@/routes/invoices';
import { index as paymentsIndex } from '@/routes/payments';
import { edit as profileEdit } from '@/routes/profile';
import { index as projectsIndex } from '@/routes/projects';
import { index as servicesIndex } from '@/routes/services';
import { mine as myTickets, index as ticketsIndex } from '@/routes/tickets';
import type { NavItem } from '@/types';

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
 * Every place the sidebar, the ⌘K palette and the "G then key" shortcuts can
 * take you, grouped the way the sidebar shows them.
 */
export function workspaceNavigation(
    counts?: SidebarCounts | null,
): NavSection[] {
    return [
        {
            items: [
                {
                    title: 'Home',
                    href: dashboard(),
                    icon: Home,
                    shortcut: 'h',
                },
                {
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
                    title: 'Overview',
                    href: overview(),
                    icon: LayoutDashboard,
                    shortcut: 'w',
                },
                {
                    title: 'Projects',
                    href: projectsIndex(),
                    icon: FolderKanban,
                    shortcut: 'p',
                },
                {
                    title: 'Tickets',
                    href: ticketsIndex(),
                    icon: Ticket,
                    badge: counts?.openTickets,
                    shortcut: 't',
                },
                {
                    title: 'Calendar',
                    href: calendar(),
                    icon: CalendarDays,
                    shortcut: 'l',
                },
                {
                    title: 'Timeline',
                    href: timeline(),
                    icon: GanttChart,
                    shortcut: 'r',
                },
                {
                    title: 'Knowledge base',
                    href: articlesIndex(),
                    icon: BookOpen,
                    shortcut: 'n',
                },
                {
                    title: 'Attendance',
                    href: attendanceIndex(),
                    icon: Clock,
                },
                {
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
                    title: 'Customers',
                    href: customersIndex(),
                    icon: Building2,
                    shortcut: 'c',
                },
                {
                    title: 'Contacts',
                    href: contactsIndex(),
                    icon: Users,
                    shortcut: 'o',
                },
                {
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
                    title: 'Invoices',
                    href: invoicesIndex(),
                    icon: Receipt,
                    shortcut: 'v',
                },
                {
                    title: 'Payments',
                    href: paymentsIndex(),
                    icon: Banknote,
                    shortcut: 'b',
                },
                {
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
 * Destinations outside the sidebar's sections that the ⌘K palette and the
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
