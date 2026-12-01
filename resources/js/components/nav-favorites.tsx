import { Link, router, usePage } from '@inertiajs/react';
import { ArrowUpRight, Building2, StarOff, Ticket } from 'lucide-react';
import {
    NavSectionLabel,
    useNavSectionFold,
} from '@/components/nav-section-label';
import { ProjectViewsSubmenu } from '@/components/nav-projects';
import {
    SidebarGroup,
    SidebarGroupAction,
    SidebarMenu,
    SidebarMenuAction,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';
import { show as showCustomer } from '@/routes/customers';
import { index, toggle } from '@/routes/favorites';
import { show as showProject } from '@/routes/projects';
import { show as showTicket } from '@/routes/tickets';
import type { SidebarFavorite } from '@/types';

const hrefs = {
    project: showProject,
    ticket: showTicket,
    customer: showCustomer,
} as const;

/**
 * The sidebar's Favorites section: the projects, tickets and customers the
 * signed-in member starred, in the order they starred them. Hidden until
 * something is starred. Folded away, it keeps only the one you're on.
 */
export function NavFavorites() {
    const favorites = usePage().props.sidebarCounts?.favorites ?? [];
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const fold = useNavSectionFold('Favorites');

    if (favorites.length === 0) {
        return null;
    }

    const unstar = (favorite: SidebarFavorite) =>
        router.post(
            toggle.url(),
            { favoritable_type: favorite.type, favoritable_id: favorite.id },
            { preserveScroll: true, preserveState: true },
        );

    return (
        <SidebarGroup className="px-2 py-1 group-data-[collapsible=icon]:hidden">
            <NavSectionLabel title="Favorites" fold={fold} />
            <SidebarGroupAction
                asChild
                title="All favorites"
                className="top-1.5"
            >
                <Link href={index()}>
                    <ArrowUpRight />
                </Link>
            </SidebarGroupAction>
            <SidebarMenu className="gap-px">
                {favorites.map((favorite) => {
                    const href = hrefs[favorite.type](favorite.id);
                    const isCurrent = isCurrentOrParentUrl(href);

                    if (fold.isFolded && !isCurrent) {
                        return null;
                    }

                    return (
                        <SidebarMenuItem
                            key={`${favorite.type}-${favorite.id}`}
                        >
                            <SidebarMenuButton
                                asChild
                                isActive={isCurrent}
                                className="h-[30px] gap-2.5 pr-7 text-sidebar-foreground data-[active=true]:bg-card data-[active=true]:font-medium data-[active=true]:text-foreground data-[active=true]:shadow-card"
                            >
                                <Link href={href} prefetch>
                                    <FavoriteIcon favorite={favorite} />
                                    <span className="truncate">
                                        {favorite.name}
                                    </span>
                                </Link>
                            </SidebarMenuButton>
                            <SidebarMenuAction
                                showOnHover
                                title="Unstar"
                                aria-label={`Unstar ${favorite.name}`}
                                onClick={() => unstar(favorite)}
                            >
                                <StarOff />
                            </SidebarMenuAction>
                            {favorite.type === 'project' && isCurrent && (
                                <ProjectViewsSubmenu projectId={favorite.id} />
                            )}
                        </SidebarMenuItem>
                    );
                })}
            </SidebarMenu>
        </SidebarGroup>
    );
}

function FavoriteIcon({ favorite }: { favorite: SidebarFavorite }) {
    if (favorite.type === 'project') {
        return (
            <span
                aria-hidden
                className={cn(
                    'hue-dot',
                    'ml-0.5 size-2.5 shrink-0 rounded-[3px]',
                )}
                style={hueStyle(favorite.hue)}
            />
        );
    }

    return favorite.type === 'ticket' ? <Ticket /> : <Building2 />;
}
