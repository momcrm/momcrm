import {
    AtSign,
    Bell,
    Building2,
    FolderKanban,
    MessageSquare,
    MessagesSquare,
    Paperclip,
    TicketPlus,
    UserPlus,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import SoftBadge from '@/components/soft-badge';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import { sentAt } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { InboxKind, NotificationItem } from '@/types';

export const kindIcons: Record<InboxKind, LucideIcon> = {
    new_ticket: TicketPlus,
    mention: AtSign,
    assignment: UserPlus,
    comment: MessageSquare,
    update: Bell,
    message: MessagesSquare,
};

/** What stands in for the sender of a notification nobody sent. */
const kindLabels: Record<InboxKind, string> = {
    new_ticket: 'New ticket',
    mention: 'Mention',
    assignment: 'Assignment',
    comment: 'Comment',
    update: 'Update',
    message: 'Message',
};

const capitalise = (text: string): string =>
    text.charAt(0).toUpperCase() + text.slice(1);

/**
 * One notification in the inbox's list: who it is from and when, what it is
 * about, what they did or wrote, and the company and assignee of its ticket.
 */
export default function NotificationRow({
    notification,
    isSelected,
    onOpen,
}: {
    notification: NotificationItem;
    isSelected: boolean;
    onOpen: () => void;
}) {
    const KindIcon = kindIcons[notification.kind] ?? Bell;
    const isUnread = notification.read_at === null;
    const { ticket } = notification;
    const about = ticket?.customer_name ?? notification.project_name;
    const AboutIcon = ticket?.customer_name ? Building2 : FolderKanban;
    const action = capitalise(notification.message);

    return (
        <button
            type="button"
            onClick={onOpen}
            aria-current={isSelected ? 'true' : undefined}
            className={cn(
                'block w-full space-y-1 px-4 py-3 text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:ring-inset',
                isSelected ? 'bg-primary/8' : 'hover:bg-accent/50',
            )}
        >
            <span className="flex items-center gap-2.5">
                {notification.actor_name ? (
                    <AssigneeAvatar
                        name={notification.actor_name}
                        className="size-6 text-[10px]"
                    />
                ) : (
                    <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                        <KindIcon className="size-3.5" />
                    </span>
                )}
                <span className="min-w-0 flex-1 truncate text-sm font-medium">
                    {notification.actor_name ??
                        kindLabels[notification.kind] ??
                        kindLabels.update}
                </span>
                {ticket?.has_files && (
                    <Paperclip
                        aria-label="Has files"
                        className="size-3.5 shrink-0 text-subtle-foreground"
                    />
                )}
                <span
                    className={cn(
                        'shrink-0 text-xs tabular-nums',
                        isUnread
                            ? 'font-medium text-primary'
                            : 'text-subtle-foreground',
                    )}
                >
                    {isUnread && <span className="sr-only">Unread, </span>}
                    {sentAt(notification.created_at)}
                </span>
            </span>
            <span
                className={cn(
                    'block truncate text-sm',
                    isUnread ? 'font-semibold' : 'text-soft-foreground',
                )}
            >
                {notification.title}
            </span>
            <span className="block truncate text-sm text-muted-foreground">
                {notification.excerpt
                    ? `${action}: ${notification.excerpt}`
                    : action}
            </span>
            {(about || ticket) && (
                <span className="flex min-h-6 items-center gap-2 pt-0.5">
                    {about && (
                        <span className="inline-flex min-w-0 items-center gap-1.5 rounded-md bg-muted px-1.5 py-0.5 text-xs text-soft-foreground">
                            <AboutIcon className="size-3 shrink-0" />
                            <span className="truncate">{about}</span>
                        </span>
                    )}
                    {ticket && (
                        <span className="ml-auto flex shrink-0">
                            {ticket.assignee_name ? (
                                <AssigneeAvatar name={ticket.assignee_name} />
                            ) : (
                                <SoftBadge tone="warning">Unassigned</SoftBadge>
                            )}
                        </span>
                    )}
                </span>
            )}
        </button>
    );
}
