import { usePage } from '@inertiajs/react';
import { NavFavorites } from '@/components/nav-favorites';
import { NavGroups } from '@/components/nav-groups';
import { NavObjects } from '@/components/nav-objects';
import { NavProjects } from '@/components/nav-projects';
import { NavSection } from '@/components/nav-section';
import { sidebarLinks, workspaceNavigation } from '@/lib/workspace-navigation';
import type { SidebarBlockKey, SidebarSection } from '@/types';

/**
 * The workspace's sections of the sidebar, in the order the team set in
 * Settings: titled groups of links, and blocks such as Favorites. Links the
 * team hid are left out; they stay in the command palette.
 */
export function NavWorkspace() {
    const { sidebarCounts, sidebarLayout } = usePage().props;
    const links = sidebarLinks(sidebarCounts);
    const sections: SidebarSection[] =
        sidebarLayout?.sections ??
        workspaceNavigation().map((section) => ({
            type: 'links',
            title: section.title ?? null,
            items: section.items.flatMap((item) =>
                item.key ? [item.key] : [],
            ),
        }));

    return sections.map((section, index) => {
        if (section.type === 'block') {
            return <NavBlock key={section.key} block={section.key} />;
        }

        const items = section.items.flatMap((key) => links.get(key) ?? []);

        if (items.length === 0) {
            return null;
        }

        return (
            <NavSection
                key={`${index}-${section.title ?? ''}`}
                section={{ title: section.title ?? undefined, items }}
                foldable
            />
        );
    });
}

function NavBlock({ block }: { block: SidebarBlockKey }) {
    const { sidebarCounts } = usePage().props;

    if (!sidebarCounts) {
        return null;
    }

    switch (block) {
        case 'favorites':
            return <NavFavorites />;
        case 'recent-projects':
            return <NavProjects projects={sidebarCounts.projects} />;
        case 'groups':
            return <NavGroups />;
        case 'objects':
            return <NavObjects />;
    }
}
