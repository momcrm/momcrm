import { Head, Link, router } from '@inertiajs/react';
import { Check, CheckCheck, Mail, PenSquare, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import EmptyState from '@/components/empty-state';
import InboxHeader from '@/components/inbox/inbox-header';
import NotificationRow from '@/components/inbox/notification-row';
import TicketDetailsPanel from '@/components/inbox/ticket-details-panel';
import TicketThread from '@/components/inbox/ticket-thread';
import SearchInput from '@/components/search-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { visitWithQuery } from '@/lib/query';
import { cn } from '@/lib/utils';
import { inbox } from '@/routes';
import { index as messagesIndex } from '@/routes/messages';
import { destroy, read, readAll } from '@/routes/notifications';
import type {
    DealListItem,
    InboxKind,
    NotificationItem,
    TicketDrawerData,
    TicketPickerOptions,
} from '@/types';

const tabs: { value: InboxKind | null; label: string; count: string }[] = [
    { value: null, label: 'All', count: 'all' },
    { value: 'new_ticket', label: 'New tickets', count: 'new_ticket' },
    { value: 'mention', label: 'Mentions', count: 'mention' },
    { value: 'assignment', label: 'Assignments', count: 'assignment' },
    { value: 'comment', label: 'Comments', count: 'comment' },
    { value: 'update', label: 'Updates', count: 'update' },
];

const RELOAD = [
    'notifications',
    'counts',
    'filters',
    'selected',
    'openDeal',
    'sidebarCounts',
];

const inPlace = { only: RELOAD, preserveScroll: true, preserveState: true };

/**
 * One of the list's small icon buttons, named when pointed at.
 */
function IconAction({
    label,
    onClick,
    disabled = false,
    children,
}: {
    label: string;
    onClick: () => void;
    disabled?: boolean;
    children: ReactNode;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="size-7"
                    aria-label={label}
                    disabled={disabled}
                    onClick={onClick}
                >
                    {children}
                </Button>
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}

export default function Inbox({
    notifications,
    counts,
    filters,
    options,
    selected,
    openDeal,
}: {
    notifications: NotificationItem[];
    counts: Record<string, number>;
    filters: { kind: InboxKind | null; unread: boolean; search: string | null };
    options: TicketPickerOptions;
    selected: TicketDrawerData | null;
    openDeal: DealListItem | null;
}) {
    // Where the details have no column of their own, they open over the page.
    const [showsDetails, setShowsDetails] = useState(false);
    const unread = notifications.filter(
        (notification) => notification.read_at === null,
    ).length;

    const open = (notification: NotificationItem) => {
        const go = () =>
            notification.subject_type === 'ticket'
                ? visitWithQuery(
                      { ticket: notification.subject_id },
                      { only: RELOAD },
                  )
                : router.visit(notification.url);

        if (notification.read_at === null) {
            router.post(
                read.url(notification.id),
                {},
                {
                    only: ['counts'],
                    preserveScroll: true,
                    preserveState: true,
                    onFinish: go,
                },
            );
        } else {
            go();
        }
    };

    return (
        <>
            <Head title="Inbox" />

            <div data-fills-page className="flex min-h-0 flex-1 flex-col">
                <InboxHeader
                    view="notifications"
                    hasOpened={selected !== null}
                    actions={
                        <>
                            <SearchInput
                                value={filters.search}
                                placeholder="Search notifications"
                                only={RELOAD}
                            />
                            {options.members.length > 1 && (
                                <Button asChild>
                                    <Link
                                        href={messagesIndex({
                                            query: { new: 1 },
                                        })}
                                    >
                                        <PenSquare />
                                        New message
                                    </Link>
                                </Button>
                            )}
                        </>
                    }
                >
                    <div className="mt-3 flex items-center gap-4">
                        <nav
                            aria-label="Kinds"
                            className="-ml-2.5 flex min-w-0 flex-1 [scrollbar-width:none] gap-1 overflow-x-auto text-sm"
                        >
                            {tabs.map((tab) => (
                                <button
                                    key={tab.label}
                                    type="button"
                                    aria-pressed={filters.kind === tab.value}
                                    onClick={() =>
                                        visitWithQuery(
                                            { kind: tab.value },
                                            { only: RELOAD },
                                        )
                                    }
                                    className={cn(
                                        'flex shrink-0 items-center gap-1.5 rounded-md px-2.5 py-1',
                                        filters.kind === tab.value
                                            ? 'bg-accent font-medium'
                                            : 'text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {tab.label}
                                    {(counts[tab.count] ?? 0) > 0 && (
                                        <span className="text-xs text-muted-foreground tabular-nums">
                                            {counts[tab.count]}
                                        </span>
                                    )}
                                </button>
                            ))}
                        </nav>
                        <label className="flex shrink-0 items-center gap-2 text-xs text-muted-foreground">
                            <Checkbox
                                checked={filters.unread}
                                onCheckedChange={(checked) =>
                                    visitWithQuery(
                                        {
                                            unread:
                                                checked === true ? '1' : null,
                                        },
                                        { only: RELOAD },
                                    )
                                }
                                aria-label="Only unread"
                            />
                            Unread only
                        </label>
                    </div>
                </InboxHeader>

                <div className="flex min-h-0 flex-1">
                    <aside
                        className={cn(
                            'w-full shrink-0 flex-col border-r md:flex md:w-80 2xl:w-[22.5rem]',
                            selected ? 'hidden' : 'flex',
                        )}
                    >
                        <div className="flex h-11 shrink-0 items-center gap-2 border-b pr-2 pl-4 text-xs text-muted-foreground">
                            <span className="flex-1 tabular-nums">
                                {notifications.length}{' '}
                                {notifications.length === 1
                                    ? 'notification'
                                    : 'notifications'}
                                {unread > 0 && `, ${unread} unread`}
                            </span>
                            <IconAction
                                label="Mark all read"
                                disabled={counts.all === 0}
                                onClick={() =>
                                    router.post(readAll.url(), {}, inPlace)
                                }
                            >
                                <CheckCheck />
                            </IconAction>
                        </div>
                        <ul className="min-h-0 flex-1 divide-y overflow-y-auto">
                            {notifications.length === 0 && (
                                <li className="px-4 py-12 text-center text-sm text-muted-foreground">
                                    {filters.search
                                        ? 'No notifications match your search.'
                                        : filters.unread
                                          ? 'No unread notifications.'
                                          : 'Nothing here yet.'}
                                </li>
                            )}
                            {notifications.map((notification) => (
                                <li
                                    key={notification.id}
                                    className="group relative"
                                >
                                    <NotificationRow
                                        notification={notification}
                                        isSelected={
                                            selected?.id ===
                                            notification.subject_id
                                        }
                                        onOpen={() => open(notification)}
                                    />
                                    <div className="pointer-events-none absolute top-2 right-2 flex gap-0.5 rounded-md border bg-card p-0.5 opacity-0 shadow-xs group-hover:pointer-events-auto group-hover:opacity-100 focus-within:pointer-events-auto focus-within:opacity-100">
                                        <IconAction
                                            label={
                                                notification.read_at
                                                    ? 'Mark unread'
                                                    : 'Mark read'
                                            }
                                            onClick={() =>
                                                router.post(
                                                    read.url(notification.id),
                                                    {
                                                        read:
                                                            notification.read_at ===
                                                            null,
                                                    },
                                                    inPlace,
                                                )
                                            }
                                        >
                                            {notification.read_at ? (
                                                <Mail />
                                            ) : (
                                                <Check />
                                            )}
                                        </IconAction>
                                        <IconAction
                                            label="Clear"
                                            onClick={() =>
                                                router.delete(
                                                    destroy.url(
                                                        notification.id,
                                                    ),
                                                    inPlace,
                                                )
                                            }
                                        >
                                            <Trash2 />
                                        </IconAction>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </aside>

                    <section
                        aria-label="Conversation"
                        className={cn(
                            'min-w-0 flex-1 flex-col md:flex',
                            selected ? 'flex' : 'hidden',
                        )}
                    >
                        {selected ? (
                            <TicketThread
                                key={selected.id}
                                ticket={selected}
                                options={options}
                                onBack={() =>
                                    visitWithQuery(
                                        { ticket: null },
                                        { only: RELOAD },
                                    )
                                }
                                onShowDetails={() => setShowsDetails(true)}
                            />
                        ) : (
                            <div className="flex h-full items-center justify-center p-6">
                                <EmptyState
                                    title="Pick a notification"
                                    description="The conversation on its ticket opens here, so you can reply straight away."
                                />
                            </div>
                        )}
                    </section>

                    {selected && (
                        <>
                            <aside
                                aria-label="Details"
                                className="hidden w-72 shrink-0 overflow-y-auto border-l xl:block"
                            >
                                <TicketDetailsPanel
                                    ticket={selected}
                                    deal={openDeal}
                                />
                            </aside>
                            <Sheet
                                open={showsDetails}
                                onOpenChange={setShowsDetails}
                            >
                                <SheetContent className="w-full gap-0 overflow-y-auto p-0 sm:max-w-sm [&>button:last-child]:top-2.75">
                                    <SheetTitle className="border-b px-4 py-3 text-sm">
                                        Details
                                    </SheetTitle>
                                    <SheetDescription className="sr-only">
                                        Who and what this ticket is about
                                    </SheetDescription>
                                    <TicketDetailsPanel
                                        ticket={selected}
                                        deal={openDeal}
                                    />
                                </SheetContent>
                            </Sheet>
                        </>
                    )}
                </div>
            </div>
        </>
    );
}

Inbox.layout = {
    breadcrumbs: [{ title: 'Inbox', href: inbox() }],
};
