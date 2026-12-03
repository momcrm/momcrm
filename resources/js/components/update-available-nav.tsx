import { Link, usePage } from '@inertiajs/react';
import { CircleArrowUp } from 'lucide-react';
import {
    SidebarGroup,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { edit as editEnvironment } from '@/routes/environment';

/**
 * Tells a platform admin, from any page, that a newer MomCRM release is out.
 * It opens Settings → Environment, where the update is started.
 */
export function UpdateAvailableNav() {
    const { availableUpdate } = usePage().props;

    if (!availableUpdate) {
        return null;
    }

    return (
        <SidebarGroup className="p-0">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        asChild
                        tooltip={{
                            children: `MomCRM ${availableUpdate} is available`,
                        }}
                        className="h-[30px] gap-2.5 text-sidebar-foreground"
                    >
                        <Link href={editEnvironment()}>
                            <CircleArrowUp className="text-primary" />
                            <span>Update available</span>
                        </Link>
                    </SidebarMenuButton>
                    <SidebarMenuBadge className="top-[5px] h-[18px] rounded-full bg-primary px-1.5 text-[11px] text-primary-foreground peer-hover/menu-button:text-primary-foreground">
                        {availableUpdate}
                    </SidebarMenuBadge>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>
    );
}
