import { Link, usePage } from '@inertiajs/react';
import {
    Bell as BellIcon,
    Building2,
    ChevronDown,
    CircleDashed,
    FolderKanban,
    Plus,
    Receipt,
    Search,
    UserPlus,
    UserRound,
} from 'lucide-react';
import { ClockControl } from '@/components/attendance/clock-control';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { useCommandPalette } from '@/components/command-palette';
import { ObjectGlyph } from '@/components/custom-objects/object-icon';
import { HeaderActionsSlot } from '@/components/header-actions';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { SidebarTrigger, useSidebar } from '@/components/ui/sidebar';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCreateContact } from '@/components/contacts/create-contact-dialog';
import { useCreateCustomer } from '@/components/customers/create-customer-dialog';
import { useCreateInvoice } from '@/components/invoices/create-invoice-dialog';
import { useCreateTicket } from '@/components/tickets/create-ticket-dialog';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { inbox } from '@/routes';
import { index as projectsIndex } from '@/routes/projects';
import { edit as teamEdit } from '@/routes/team';
import type { BreadcrumbItem as BreadcrumbItemType, TitleIcon } from '@/types';

function NewMenu() {
    const { openCreateTicket } = useCreateTicket();
    const { openCreateCustomer } = useCreateCustomer();
    const { openCreateContact } = useCreateContact();
    const { openCreateInvoice } = useCreateInvoice();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" size="sm" className="h-7 gap-1 px-2">
                    <Plus />
                    New
                    <ChevronDown className="size-3.5! text-muted-foreground" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-48">
                <DropdownMenuLabel className="text-[11px] font-medium tracking-wide text-subtle-foreground uppercase">
                    Create
                </DropdownMenuLabel>
                <DropdownMenuItem onSelect={() => openCreateTicket()}>
                    <CircleDashed />
                    Ticket
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => openCreateCustomer()}>
                    <Building2 />
                    Company
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => openCreateContact()}>
                    <UserRound />
                    Contact
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <Link href={projectsIndex({ query: { new: 1 } })}>
                        <FolderKanban />
                        Project
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem onSelect={() => openCreateInvoice()}>
                    <Receipt />
                    Invoice
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem asChild>
                    <Link href={teamEdit()}>
                        <UserPlus />
                        Invite member
                    </Link>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * Takes you to the inbox and says whether anything in it is unread, counting
 * what the sidebar's Inbox link counts. It stands in for that link's badge
 * wherever the badge can't be seen.
 */
function InboxBell() {
    const { sidebarCounts } = usePage().props;
    const unread =
        (sidebarCounts?.unreadNotifications ?? 0) +
        (sidebarCounts?.unreadMessages ?? 0);

    return (
        <Button variant="ghost" size="icon" className="relative size-7" asChild>
            <Link
                href={inbox()}
                aria-label={unread > 0 ? `Inbox, ${unread} unread` : 'Inbox'}
            >
                <BellIcon />
                {unread > 0 && (
                    <span className="absolute top-1 right-1 size-2 rounded-full bg-primary ring-2 ring-background" />
                )}
            </Link>
        </Button>
    );
}

function AccountMenu() {
    const { auth } = usePage().props;
    const getInitials = useInitials();

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="rounded-full outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                aria-label="Account menu"
            >
                <Avatar className="size-7">
                    <AvatarImage src={auth.user.avatar} alt={auth.user.name} />
                    <AvatarFallback className="bg-accent text-[11px] font-medium">
                        {getInitials(auth.user.name)}
                    </AvatarFallback>
                </Avatar>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                <UserMenuContent user={auth.user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * The bar above every page: where you are on the left, and search, create
 * and your account on the right. A page can name itself in the middle, as
 * near the centre as the two sides leave room for, and put its main action
 * before the search (`HeaderActions`).
 */
export function AppSidebarHeader({
    breadcrumbs = [],
    title,
    titleIcon,
}: {
    breadcrumbs?: BreadcrumbItemType[];
    title?: string;
    titleIcon?: TitleIcon;
}) {
    const { open: openPalette } = useCommandPalette();
    const { state, isMobile } = useSidebar();
    const isSidebarOutOfSight = state === 'collapsed' || isMobile;

    return (
        <header className="sticky top-0 z-20 flex h-[46px] shrink-0 items-center gap-2 border-b bg-background/90 px-4 backdrop-blur">
            <div
                className={cn(
                    'flex min-w-0 items-center gap-2',
                    title && 'flex-1 basis-0',
                )}
            >
                {isSidebarOutOfSight && (
                    <SidebarTrigger className="-ml-1 size-7" />
                )}
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            {title && (
                <span className="hidden shrink-0 items-center gap-1.5 px-2 text-[13px] font-semibold md:flex">
                    {titleIcon && (
                        <ObjectGlyph
                            icon={titleIcon.icon}
                            hue={titleIcon.hue}
                        />
                    )}
                    {title}
                </span>
            )}

            <div
                className={cn(
                    'ml-auto flex items-center gap-2',
                    title && 'flex-1 basis-0 justify-end',
                )}
            >
                <HeaderActionsSlot />
                <button
                    type="button"
                    onClick={openPalette}
                    className="flex h-7 items-center gap-2 rounded-md border bg-card px-2 text-sm text-subtle-foreground shadow-xs transition-colors hover:text-muted-foreground md:w-56"
                >
                    <Search className="size-3.5" />
                    <span className="hidden md:inline">Search or jump to…</span>
                    <kbd className="ml-auto hidden size-4 items-center justify-center rounded-sm border bg-muted font-mono text-[10px] leading-none md:flex">
                        /
                    </kbd>
                </button>
                {isSidebarOutOfSight && <InboxBell />}
                <NewMenu />
                <ClockControl />
                <AccountMenu />
            </div>
        </header>
    );
}
