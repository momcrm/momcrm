import { Link, router } from '@inertiajs/react';
import {
    AlignLeft,
    Building2,
    Check,
    ChevronDown,
    ChevronLeft,
    FileText,
    Link2,
    Mail,
    Maximize2,
    MoreHorizontal,
    PanelRight,
    RotateCcw,
    Star,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import LinkedText from '@/components/linked-text';
import SoftBadge from '@/components/soft-badge';
import EmailFrame from '@/components/tickets/email-frame';
import { Picker } from '@/components/tickets/property-editors';
import {
    CommentBody,
    Composer,
    Delivery,
    useSendingPoll,
} from '@/components/tickets/ticket-conversation';
import {
    AssigneeAvatar,
    assigneeChoices,
    defaultStatusId,
    DueChip,
    isClosedStatus,
    ProjectTag,
    useTicketStatuses,
} from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useTicketActions } from '@/hooks/use-ticket-actions';
import { hueStyle } from '@/lib/colors';
import { sentAt } from '@/lib/format';
import { cn } from '@/lib/utils';
import {
    destroy as destroyComment,
    store as storeComment,
} from '@/routes/comments';
import { index as ticketsIndex, show as showTicket } from '@/routes/tickets';
import type {
    TicketComment,
    TicketDrawerData,
    TicketPickerOptions,
} from '@/types';

const NONE = '__none__';

/** What the open ticket is reloaded as. */
const RELOAD = ['selected'];

const chipClass = 'h-7 w-auto max-w-56 gap-1.5 rounded-md px-2 text-ui';

/**
 * The inbox's middle column: the open ticket's title and the fields people
 * change while answering, its messages with all but the newest folded to a
 * line, and the box to answer in, always in reach at the bottom.
 */
export default function TicketThread({
    ticket,
    options,
    onBack,
    onShowDetails,
}: {
    ticket: TicketDrawerData;
    options: TicketPickerOptions;
    onBack: () => void;
    onShowDetails: () => void;
}) {
    const { comments } = ticket;
    const hasOpening = Boolean(ticket.description || ticket.original_email_id);
    const newestId = comments.at(-1)?.id ?? ticket.id;
    // The newest message when the ticket was opened stays open when another
    // arrives, so it doesn't fold while it is being read.
    const [firstNewestId] = useState(newestId);
    const [chosen, setChosen] = useState<Record<string, boolean>>({});
    const isOpen = (id: string) =>
        chosen[id] ?? (id === newestId || id === firstNewestId);
    const toggle = (id: string) =>
        setChosen((current) => ({ ...current, [id]: !isOpen(id) }));
    const count = comments.length + (hasOpening ? 1 : 0);

    useSendingPoll(comments, RELOAD);

    return (
        <>
            <ThreadHeader
                ticket={ticket}
                options={options}
                count={count}
                onBack={onBack}
                onShowDetails={onShowDetails}
            />
            <div className="min-h-0 flex-1 overflow-y-auto">
                <ol className="space-y-3 p-4">
                    {count === 0 && (
                        <li className="py-8 text-center text-sm text-muted-foreground">
                            Nothing written yet. Start the conversation below.
                        </li>
                    )}
                    {hasOpening && (
                        <OpeningMessage
                            ticket={ticket}
                            isOpen={isOpen(ticket.id)}
                            isNewest={newestId === ticket.id}
                            onToggle={() => toggle(ticket.id)}
                        />
                    )}
                    {comments.map((comment) => (
                        <CommentMessage
                            key={comment.id}
                            comment={comment}
                            options={options}
                            isOpen={isOpen(comment.id)}
                            isNewest={newestId === comment.id}
                            onToggle={() => toggle(comment.id)}
                        />
                    ))}
                </ol>
            </div>
            <div className="shrink-0 px-4 pb-4">
                <Composer
                    storeUrl={storeComment.url(ticket.id)}
                    members={options.members}
                    reload={RELOAD}
                    reply={ticket.reply}
                />
            </div>
        </>
    );
}

function ThreadHeader({
    ticket,
    options,
    count,
    onBack,
    onShowDetails,
}: {
    ticket: TicketDrawerData;
    options: TicketPickerOptions;
    count: number;
    onBack: () => void;
    onShowDetails: () => void;
}) {
    const { updateTicket, toggleStar } = useTicketActions();
    const statuses = useTicketStatuses(ticket.status_id);
    const status = statuses.find((choice) => choice.id === ticket.status_id);
    const isClosed = isClosedStatus(statuses, ticket.status_id);
    const save = (fields: Record<string, unknown>) =>
        updateTicket(ticket.id, fields);

    const copyLink = () => {
        void navigator.clipboard
            .writeText(`${window.location.origin}${showTicket.url(ticket.id)}`)
            .then(() => toast.success('Link copied.'));
    };

    return (
        <header className="shrink-0 space-y-2.5 border-b px-4 py-3">
            <button
                type="button"
                onClick={onBack}
                className="flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground md:hidden"
            >
                <ChevronLeft className="size-4" />
                Inbox
            </button>
            <div className="flex items-start gap-2">
                <h2 className="min-w-0 flex-1 text-base font-semibold break-words">
                    {ticket.title}{' '}
                    <span className="font-mono text-xs font-normal text-subtle-foreground">
                        #{ticket.number}
                    </span>
                </h2>
                <div className="flex shrink-0 items-center gap-0.5">
                    {(isClosed ? ticket.can.reopen : ticket.can.close) && (
                        <HeaderAction
                            label={isClosed ? 'Reopen' : 'Mark complete'}
                        >
                            <button
                                type="button"
                                onClick={() =>
                                    save({
                                        status_id: defaultStatusId(
                                            statuses,
                                            isClosed ? 'open' : 'closed',
                                        ),
                                    })
                                }
                            >
                                {isClosed ? <RotateCcw /> : <Check />}
                            </button>
                        </HeaderAction>
                    )}
                    <HeaderAction label="Open ticket">
                        <Link
                            href={ticketsIndex({
                                query: { ticket: ticket.id },
                            })}
                        >
                            <Maximize2 />
                        </Link>
                    </HeaderAction>
                    <HeaderAction label="Details" className="xl:hidden">
                        <button type="button" onClick={onShowDetails}>
                            <PanelRight />
                        </button>
                    </HeaderAction>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                aria-label="More"
                            >
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-40">
                            <DropdownMenuItem
                                onSelect={() => toggleStar(ticket.id)}
                            >
                                <Star
                                    className={cn(
                                        ticket.is_favorite &&
                                            'fill-amber-400 text-amber-400',
                                    )}
                                />
                                {ticket.is_favorite ? 'Unstar' : 'Star'}
                            </DropdownMenuItem>
                            <DropdownMenuItem onSelect={copyLink}>
                                <Link2 />
                                Copy link
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </div>
            <div className="flex flex-wrap items-center gap-2">
                <Picker
                    label="Assignee"
                    value={ticket.assignee_id ?? NONE}
                    choices={[
                        { value: NONE, label: 'Unassigned' },
                        ...assigneeChoices(
                            options.members,
                            options.groups.find(
                                (group) => group.id === ticket.group_id,
                            ),
                        ),
                    ]}
                    onChange={(id) =>
                        save({ assignee_id: id === NONE ? null : id })
                    }
                    className={cn(chipClass, 'border bg-card')}
                >
                    <AssigneeAvatar name={ticket.assignee_name} />
                    <span className="truncate">
                        {ticket.assignee_name ?? 'Unassigned'}
                    </span>
                    <ChevronDown className="size-3.5 shrink-0 text-muted-foreground" />
                </Picker>
                <Picker
                    label="Company"
                    value={ticket.customer_id ?? NONE}
                    choices={[
                        { value: NONE, label: 'No company' },
                        ...options.customers.map((customer) => ({
                            value: customer.id,
                            label: customer.name,
                        })),
                    ]}
                    onChange={(id) =>
                        save({ customer_id: id === NONE ? null : id })
                    }
                    className={cn(chipClass, 'bg-muted')}
                >
                    <Building2 className="size-3.5 shrink-0 text-muted-foreground" />
                    <span className="truncate">
                        {ticket.customer_name ?? 'No company'}
                    </span>
                    <ChevronDown className="size-3.5 shrink-0 text-muted-foreground" />
                </Picker>
                <Picker
                    label="Status"
                    value={ticket.status_id ?? NONE}
                    choices={statuses.map((choice) => ({
                        value: choice.id,
                        label: choice.name,
                        hue: choice.hue,
                    }))}
                    onChange={(status_id) => save({ status_id })}
                    className="h-7 w-auto px-0.5"
                >
                    <span
                        className="truncate rounded-md hue-soft px-2 py-0.5 text-ui font-medium"
                        style={hueStyle(status?.hue ?? null)}
                    >
                        {status?.name ?? 'No status'}
                    </span>
                </Picker>
                {ticket.project_name && (
                    <ProjectTag
                        name={ticket.project_name}
                        hue={ticket.project_hue}
                    />
                )}
                <DueChip dueOn={ticket.due_on} isClosed={isClosed} />
                <span className="ml-auto text-xs whitespace-nowrap text-muted-foreground">
                    {count} {count === 1 ? 'message' : 'messages'}
                </span>
            </div>
        </header>
    );
}

/** An icon in the header, as a button or a link, named when pointed at. */
function HeaderAction({
    label,
    className,
    children,
}: {
    label: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className={cn('size-7', className)}
                    aria-label={label}
                    asChild
                >
                    {children}
                </Button>
            </TooltipTrigger>
            <TooltipContent>{label}</TooltipContent>
        </Tooltip>
    );
}

/**
 * What opened the ticket: the email as it was sent, or its description. It
 * is from whoever wrote in; a ticket a teammate made says "Description".
 */
function OpeningMessage({
    ticket,
    isOpen,
    isNewest,
    onToggle,
}: {
    ticket: TicketDrawerData;
    isOpen: boolean;
    isNewest: boolean;
    onToggle: () => void;
}) {
    const { requester } = ticket;

    return (
        <Message
            author={requester ? (requester.name ?? requester.email) : null}
            detail={
                requester
                    ? requester.name && requester.email
                    : 'What the ticket is about'
            }
            preview={ticket.description ?? ''}
            sentOn={ticket.created_at ?? null}
            emailId={ticket.original_email_id}
            isOpen={isOpen}
            isNewest={isNewest}
            onToggle={onToggle}
        >
            <LinkedText text={ticket.description ?? ''} />
        </Message>
    );
}

function CommentMessage({
    comment,
    options,
    isOpen,
    isNewest,
    onToggle,
}: {
    comment: TicketComment;
    options: TicketPickerOptions;
    isOpen: boolean;
    isNewest: boolean;
    onToggle: () => void;
}) {
    const to = comment.delivery?.to ?? [];
    const detail =
        comment.sender_email ??
        (to.length > 0
            ? `To ${to.join(', ')}`
            : comment.visibility === 'internal'
              ? 'Internal note'
              : null);

    return (
        <Message
            author={comment.author_name ?? 'Someone'}
            detail={detail}
            preview={comment.body}
            sentOn={comment.created_at}
            emailId={comment.original_email_id ?? null}
            isOpen={isOpen}
            isNewest={isNewest}
            onToggle={onToggle}
            badge={
                comment.sender_email ? (
                    <SoftBadge tone="info">
                        {comment.from_portal ? 'Customer · portal' : 'Customer'}
                    </SoftBadge>
                ) : (
                    <Delivery comment={comment} />
                )
            }
            onDelete={
                comment.can_delete
                    ? () =>
                          router.delete(destroyComment.url(comment.id), {
                              only: RELOAD,
                              preserveScroll: true,
                              preserveState: true,
                          })
                    : undefined
            }
        >
            <CommentBody comment={comment} members={options.members} />
        </Message>
    );
}

/**
 * A message as a card: one line when folded, and all of it when open. One
 * that came in by email is shown as its sender laid it out, and can be read
 * as plain text instead.
 */
function Message({
    author,
    detail,
    preview,
    sentOn,
    emailId,
    badge,
    isOpen,
    isNewest,
    onToggle,
    onDelete,
    children,
}: {
    /** Null for a ticket's description, which is from nobody in particular. */
    author: string | null;
    detail: string | null;
    preview: string;
    sentOn: string | null;
    emailId: string | null;
    badge?: ReactNode;
    isOpen: boolean;
    isNewest: boolean;
    onToggle: () => void;
    onDelete?: () => void;
    /** The message as text. */
    children: ReactNode;
}) {
    const [showsEmail, setShowsEmail] = useState(true);
    const name = author ?? 'Description';
    const face = (size: string) =>
        author ? (
            <AssigneeAvatar name={author} className={size} />
        ) : (
            <span
                className={cn(
                    'flex shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground',
                    size,
                )}
            >
                <FileText className="size-3.5" />
            </span>
        );
    const time = (
        <span
            title={sentOn ? new Date(sentOn).toLocaleString() : undefined}
            className="shrink-0 text-xs text-muted-foreground tabular-nums"
        >
            {sentAt(sentOn)}
        </span>
    );

    if (!isOpen) {
        return (
            <li className="rounded-lg border bg-card">
                <button
                    type="button"
                    onClick={onToggle}
                    aria-expanded={false}
                    className="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2.5 text-left text-sm outline-none hover:bg-accent/40 focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    {face('size-6 text-[10px]')}
                    <span className="max-w-[45%] shrink-0 truncate font-medium">
                        {name}
                    </span>
                    <span className="min-w-0 flex-1 truncate text-muted-foreground">
                        {preview}
                    </span>
                    {time}
                </button>
            </li>
        );
    }

    return (
        <li
            className={cn(
                'rounded-lg border bg-card p-4',
                isNewest && 'border-primary/35',
            )}
        >
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    onClick={onToggle}
                    aria-expanded
                    title="Fold this message"
                    className="flex min-w-0 flex-1 items-center gap-3 rounded-md text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    {face('size-9 text-xs')}
                    <span className="min-w-0">
                        <span className="block truncate text-sm font-semibold">
                            {name}
                        </span>
                        {detail && (
                            <span className="block truncate text-xs text-muted-foreground">
                                {detail}
                            </span>
                        )}
                    </span>
                </button>
                {badge}
                {time}
                {(emailId || onDelete) && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-7"
                                aria-label="Message options"
                            >
                                <MoreHorizontal />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-40">
                            {emailId && (
                                <DropdownMenuItem
                                    onSelect={() => setShowsEmail(!showsEmail)}
                                >
                                    {showsEmail ? <AlignLeft /> : <Mail />}
                                    {showsEmail ? 'Show text' : 'Show email'}
                                </DropdownMenuItem>
                            )}
                            {onDelete && (
                                <DropdownMenuItem
                                    variant="destructive"
                                    onSelect={onDelete}
                                >
                                    <Trash2 />
                                    Delete
                                </DropdownMenuItem>
                            )}
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
            {emailId && showsEmail ? (
                <EmailFrame messageId={emailId} canFold className="mt-3" />
            ) : (
                <p className="mt-3 text-sm leading-relaxed break-words whitespace-pre-line">
                    {children}
                </p>
            )}
        </li>
    );
}
