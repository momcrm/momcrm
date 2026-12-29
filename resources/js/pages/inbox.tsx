import { Head, Link, router } from '@inertiajs/react';
import {
    Check,
    CheckCheck,
    ChevronLeft,
    Mail,
    Maximize2,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import EmptyState from '@/components/empty-state';
import InboxViews from '@/components/inbox/inbox-views';
import NotificationLine from '@/components/inbox/notification-line';
import LinkedText from '@/components/linked-text';
import EmailFrame from '@/components/tickets/email-frame';
import EmailViewToggle from '@/components/tickets/email-view-toggle';
import TicketConversation from '@/components/tickets/ticket-conversation';
import {
    DueChip,
    ProjectTag,
    TicketStatusPill,
    useIsClosedStatus,
} from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { visitWithQuery } from '@/lib/query';
import { cn } from '@/lib/utils';
import { store as storeComment } from '@/routes/comments';
import { inbox } from '@/routes';
import { destroy, read, readAll } from '@/routes/notifications';
import { index as ticketsIndex } from '@/routes/tickets';
import type {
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
    'sidebarCounts',
];

const inPlace = { only: RELOAD, preserveScroll: true, preserveState: true };

/**
 * One of the small buttons that appear over a notification's row.
 */
function RowAction({
    label,
    onClick,
    children,
}: {
    label: string;
    onClick: () => void;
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
}: {
    notifications: NotificationItem[];
    counts: Record<string, number>;
    filters: { kind: InboxKind | null; unread: boolean };
    options: TicketPickerOptions;
    selected: TicketDrawerData | null;
}) {
    const isClosed = useIsClosedStatus();
    // The ticket whose email is shown as text; any other opens as it was sent.
    const [textTicketId, setTextTicketId] = useState<string | null>(null);
    const emailId = selected?.original_email_id ?? null;
    const showsEmail = emailId !== null && textTicketId !== selected?.id;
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

            <div className="sticky top-[46px] flex h-[calc(100svh-46px)] min-h-0">
                <aside
                    className={cn(
                        'w-full shrink-0 flex-col border-r md:flex md:max-w-md',
                        selected ? 'hidden' : 'flex',
                    )}
                >
                    <div className="flex items-center gap-2 px-4 pt-4 pb-2">
                        <h1 className="text-lg font-semibold">Inbox</h1>
                        <label className="ml-auto flex items-center gap-2 text-xs text-muted-foreground">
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
                        <Button
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label="Mark all read"
                            disabled={counts.all === 0}
                            onClick={() =>
                                router.post(readAll.url(), {}, inPlace)
                            }
                        >
                            <CheckCheck />
                        </Button>
                    </div>
                    <InboxViews current="notifications" />
                    <div className="border-b">
                        <nav
                            aria-label="Kinds"
                            className="-mb-px flex [scrollbar-width:none] gap-3 overflow-x-auto px-4 text-sm"
                        >
                            {tabs.map((tab) => (
                                <button
                                    key={tab.label}
                                    type="button"
                                    onClick={() =>
                                        visitWithQuery(
                                            { kind: tab.value },
                                            { only: RELOAD },
                                        )
                                    }
                                    className={cn(
                                        'flex shrink-0 items-center gap-1.5 border-b-2 py-2',
                                        filters.kind === tab.value
                                            ? 'border-foreground font-medium'
                                            : 'border-transparent text-muted-foreground hover:text-foreground',
                                    )}
                                >
                                    {tab.label}
                                    {(counts[tab.count] ?? 0) > 0 && (
                                        <span className="rounded-full bg-primary/10 px-1.5 text-[11px] text-primary tabular-nums">
                                            {counts[tab.count]}
                                        </span>
                                    )}
                                </button>
                            ))}
                        </nav>
                    </div>
                    <ul className="flex-1 divide-y overflow-y-auto">
                        {notifications.length === 0 && (
                            <li className="px-4 py-12 text-center text-sm text-muted-foreground">
                                {filters.unread
                                    ? 'No unread notifications.'
                                    : 'Nothing here yet.'}
                            </li>
                        )}
                        {notifications.map((notification) => (
                            <li
                                key={notification.id}
                                className="group relative"
                            >
                                <button
                                    type="button"
                                    onClick={() => open(notification)}
                                    className={cn(
                                        'flex w-full px-4 py-3 text-left hover:bg-accent/50',
                                        selected?.id ===
                                            notification.subject_id &&
                                            'bg-accent/60',
                                    )}
                                >
                                    <NotificationLine
                                        notification={notification}
                                        compact
                                    />
                                </button>
                                <div className="pointer-events-none absolute top-2 right-2 flex gap-0.5 rounded-md border bg-card p-0.5 opacity-0 shadow-xs group-hover:pointer-events-auto group-hover:opacity-100 focus-within:pointer-events-auto focus-within:opacity-100">
                                    <RowAction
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
                                    </RowAction>
                                    <RowAction
                                        label="Clear"
                                        onClick={() =>
                                            router.delete(
                                                destroy.url(notification.id),
                                                inPlace,
                                            )
                                        }
                                    >
                                        <Trash2 />
                                    </RowAction>
                                </div>
                            </li>
                        ))}
                    </ul>
                </aside>

                <section
                    className={cn(
                        'min-w-0 flex-1 overflow-y-auto md:block',
                        selected ? 'block' : 'hidden',
                    )}
                >
                    {selected ? (
                        <div className="mx-auto max-w-2xl space-y-5 p-4 md:p-6">
                            <button
                                type="button"
                                onClick={() =>
                                    visitWithQuery(
                                        { ticket: null },
                                        { only: RELOAD },
                                    )
                                }
                                className="flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground md:hidden"
                            >
                                <ChevronLeft className="size-4" />
                                Inbox
                            </button>
                            <header className="space-y-2">
                                <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                    <span className="font-mono text-xs">
                                        #{selected.number}
                                    </span>
                                    <ProjectTag
                                        name={selected.project_name}
                                        hue={selected.project_hue}
                                    />
                                    {!selected.project_name &&
                                        selected.customer_name}
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="ml-auto h-7"
                                        asChild
                                    >
                                        <Link
                                            href={ticketsIndex({
                                                query: { ticket: selected.id },
                                            })}
                                        >
                                            <Maximize2 />
                                            Open ticket
                                        </Link>
                                    </Button>
                                </div>
                                <h2 className="text-xl font-semibold">
                                    {selected.title}
                                </h2>
                                <div className="flex items-center gap-3">
                                    <TicketStatusPill
                                        statusId={selected.status_id}
                                    />
                                    <DueChip
                                        dueOn={selected.due_on}
                                        isClosed={isClosed(selected.status_id)}
                                    />
                                    {emailId && (
                                        <EmailViewToggle
                                            value={
                                                showsEmail ? 'email' : 'text'
                                            }
                                            onChange={(view) =>
                                                setTextTicketId(
                                                    view === 'text'
                                                        ? selected.id
                                                        : null,
                                                )
                                            }
                                            className="ml-auto"
                                        />
                                    )}
                                </div>
                                {showsEmail ? (
                                    <EmailFrame
                                        key={emailId}
                                        messageId={emailId}
                                        canFold
                                        className="pt-1"
                                    />
                                ) : (
                                    selected.description && (
                                        <p className="pt-1 text-sm break-words whitespace-pre-line text-muted-foreground">
                                            <LinkedText
                                                text={selected.description}
                                            />
                                        </p>
                                    )
                                )}
                            </header>
                            <TicketConversation
                                storeUrl={storeComment.url(selected.id)}
                                comments={selected.comments}
                                activity={selected.activity}
                                members={options.members}
                                reload={['selected']}
                                reply={selected.reply}
                            />
                        </div>
                    ) : (
                        <div className="flex h-full items-center justify-center p-6">
                            <EmptyState
                                title="Pick a notification"
                                description="The conversation on its ticket opens here, so you can reply straight away."
                            />
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}

Inbox.layout = {
    breadcrumbs: [{ title: 'Inbox', href: inbox() }],
};
