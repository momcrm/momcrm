import { Link, usePage } from '@inertiajs/react';
import { Bell, ChevronDown, MessagesSquare } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { inbox } from '@/routes';
import { index as messagesIndex } from '@/routes/messages';

type InboxView = 'notifications' | 'messages';

/**
 * The bar across the top of the inbox: which of its views is open, what can
 * be done there, and under it the view's own tabs. On a phone it makes way
 * for what was opened from the list.
 */
export default function InboxHeader({
    view,
    actions,
    hasOpened,
    children,
}: {
    view: InboxView;
    actions: ReactNode;
    /** Whether something from the list is open. */
    hasOpened: boolean;
    children?: ReactNode;
}) {
    return (
        <header
            className={cn(
                'shrink-0 border-b px-4 pt-4 pb-3 md:block md:px-5',
                hasOpened && 'hidden',
            )}
        >
            <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                <h1 className="text-lg font-semibold">Inbox</h1>
                <ViewMenu view={view} />
                <div className="flex w-full min-w-0 items-center gap-2 sm:ml-auto sm:w-auto">
                    {actions}
                </div>
            </div>
            {children}
        </header>
    );
}

/**
 * Switches between notifications and direct messages. It says how many are
 * unread in the view that isn't open, since that one is out of sight.
 */
function ViewMenu({ view }: { view: InboxView }) {
    const { sidebarCounts } = usePage().props;
    const views = [
        {
            value: 'notifications',
            label: 'Notifications',
            icon: Bell,
            href: inbox(),
            unread: sidebarCounts?.unreadNotifications ?? 0,
        },
        {
            value: 'messages',
            label: 'Messages',
            icon: MessagesSquare,
            href: messagesIndex(),
            unread: sidebarCounts?.unreadMessages ?? 0,
        },
    ] as const;
    const current = views.find((item) => item.value === view) ?? views[0];
    const other = views.find((item) => item.value !== view) ?? views[1];

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline">
                    <current.icon className="text-primary" />
                    {current.label}
                    {other.unread > 0 && (
                        <span
                            title={`${other.unread} unread in ${other.label}`}
                            className="rounded-full bg-primary/10 px-1.5 text-[11px] text-primary tabular-nums"
                        >
                            +{other.unread}
                        </span>
                    )}
                    <ChevronDown className="size-3.5 text-muted-foreground" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-52">
                {views.map((item) => (
                    <DropdownMenuItem key={item.value} asChild>
                        <Link
                            href={item.href}
                            aria-current={
                                item.value === view ? 'page' : undefined
                            }
                            className={cn(item.value === view && 'font-medium')}
                        >
                            <item.icon />
                            {item.label}
                            {item.unread > 0 && (
                                <span className="ml-auto text-xs text-muted-foreground tabular-nums">
                                    {item.unread} unread
                                </span>
                            )}
                        </Link>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
