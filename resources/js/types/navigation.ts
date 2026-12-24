import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

/** A link the team's sidebar can place in one of its sections. */
export type SidebarLinkKey =
    | 'home'
    | 'inbox'
    | 'my-tickets'
    | 'overview'
    | 'projects'
    | 'tickets'
    | 'calendar'
    | 'timeline'
    | 'knowledge-base'
    | 'attendance'
    | 'members'
    | 'customers'
    | 'contacts'
    | 'leads'
    | 'deals'
    | 'segments'
    | 'broadcasts'
    | 'sequences'
    | 'services'
    | 'invoices'
    | 'payments'
    | 'bank-feeds';

/** A section of the sidebar whose entries change with the team's records. */
export type SidebarBlockKey =
    | 'favorites'
    | 'recent-projects'
    | 'groups'
    | 'objects';

export type SidebarSection =
    | { type: 'links'; title: string | null; items: SidebarLinkKey[] }
    | { type: 'block'; key: SidebarBlockKey };

/** The order of the team's sidebar, and what it hides. */
export type SidebarLayout = {
    sections: SidebarSection[];
    hidden: (SidebarLinkKey | SidebarBlockKey)[];
};

export type NavItem = {
    /** Where the team's sidebar places this link; set on sidebar links only. */
    key?: SidebarLinkKey;
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** A count shown on the right, e.g. open tickets. Hidden when 0. */
    badge?: number | null;
    /** Show the badge as a coloured pill, for counts that need attention. */
    highlightBadge?: boolean;
    /** The key pressed after "G" to jump here, e.g. "t" for G then T. */
    shortcut?: string;
};
