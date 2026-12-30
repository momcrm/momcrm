import { Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    Building2,
    CircleDot,
    History,
    Mail,
    MapPin,
    MessageSquare,
    Paperclip,
    Phone,
    UserPlus,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { attachmentIcon } from '@/components/attachments';
import { dealAmount, useDealStatuses } from '@/components/deals/deal-meta';
import { describe } from '@/components/tickets/ticket-conversation';
import { AssigneeAvatar, formatDay } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import { hueStyle } from '@/lib/colors';
import { formatBytes, sentAt, timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import { show as showCustomer } from '@/routes/customers';
import { show as showDeal } from '@/routes/deals';
import type { DealListItem, TicketDrawerData } from '@/types';

/** How many of the latest changes are listed; the ticket has the rest. */
const ACTIVITY_SHOWN = 6;

const activityIcons: Record<string, LucideIcon> = {
    ticket_status_changed: CircleDot,
    ticket_closed: CircleDot,
    ticket_reopened: CircleDot,
    ticket_assigned: UserPlus,
    ticket_commented: MessageSquare,
    attachment_added: Paperclip,
};

/**
 * The inbox's right column: who the open ticket is from, the deal being
 * worked on with them, what changed lately, and the ticket's files.
 */
export default function TicketDetailsPanel({
    ticket,
    deal,
}: {
    ticket: TicketDrawerData;
    deal: DealListItem | null;
}) {
    return (
        <div className="divide-y">
            <ContactSection ticket={ticket} />
            {deal && <DealSection deal={deal} />}
            <Section title="Recent activity">
                {ticket.activity.length === 0 && (
                    <Nothing>No changes yet.</Nothing>
                )}
                <ul className="space-y-3">
                    {ticket.activity.slice(0, ACTIVITY_SHOWN).map((item) => (
                        <Item
                            key={item.id}
                            icon={activityIcons[item.type] ?? History}
                            detail={timeAgo(item.created_at)}
                        >
                            <span className="font-medium">
                                {item.actor ?? 'Someone'}
                            </span>{' '}
                            <span className="text-muted-foreground">
                                {describe(item)}
                            </span>
                        </Item>
                    ))}
                </ul>
            </Section>
            <Section title="Files in this ticket">
                {ticket.attachments.length === 0 && (
                    <Nothing>No files.</Nothing>
                )}
                <ul className="space-y-3">
                    {ticket.attachments.map((file) => (
                        <Item
                            key={file.id}
                            icon={attachmentIcon(file)}
                            detail={`${formatBytes(file.size)} · ${sentAt(file.created_at)}`}
                        >
                            <a
                                href={file.url}
                                className="font-medium break-words hover:underline"
                            >
                                {file.name}
                            </a>
                        </Item>
                    ))}
                </ul>
            </Section>
        </div>
    );
}

/**
 * The ticket's contact, or else whoever wrote in, and how to reach them.
 */
function ContactSection({ ticket }: { ticket: TicketDrawerData }) {
    const { contact, requester } = ticket;
    const name = contact?.name ?? requester?.name ?? requester?.email ?? null;
    const email = contact?.email ?? requester?.email ?? null;
    const phone = contact?.phone ?? null;

    return (
        <Section title="Contact">
            {name ? (
                <div className="flex items-center gap-3">
                    <AssigneeAvatar name={name} className="size-9 text-xs" />
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold">{name}</p>
                        <p className="truncate text-xs text-muted-foreground">
                            {contact?.position ??
                                (requester
                                    ? `Wrote in by ${requester.via === 'portal' ? 'the portal' : 'email'}`
                                    : 'Contact')}
                        </p>
                    </div>
                </div>
            ) : (
                <Nothing>Nobody is set as this ticket’s contact.</Nothing>
            )}
            <ul className="space-y-2.5 text-sm">
                {email && (
                    <Fact icon={Mail}>
                        <a
                            href={`mailto:${email}`}
                            className="truncate hover:underline"
                        >
                            {email}
                        </a>
                    </Fact>
                )}
                {phone && (
                    <Fact icon={Phone}>
                        <a
                            href={`tel:${phone.replace(/\s+/g, '')}`}
                            className="truncate hover:underline"
                        >
                            {phone}
                        </a>
                    </Fact>
                )}
                {ticket.customer_id && ticket.customer_name && (
                    <Fact icon={Building2}>
                        <Link
                            href={showCustomer(ticket.customer_id)}
                            className="truncate hover:underline"
                        >
                            {ticket.customer_name}
                        </Link>
                    </Fact>
                )}
                {ticket.location_name && (
                    <Fact icon={MapPin}>
                        <span className="truncate">{ticket.location_name}</span>
                    </Fact>
                )}
            </ul>
        </Section>
    );
}

/**
 * The open deal with the ticket's contact or company, and how far along the
 * team's stages it is: every status but the ones that mean it was lost.
 */
function DealSection({ deal }: { deal: DealListItem }) {
    const stages = useDealStatuses(deal.status_id).filter(
        (status) => status.category !== 'lost',
    );
    const index = stages.findIndex((status) => status.id === deal.status_id);
    const stage = stages[index];
    const party = deal.customer_name ?? deal.contact_name;

    return (
        <Section title="Open deal">
            <div
                className="space-y-3 rounded-lg border bg-card p-3.5"
                style={hueStyle(stage?.hue ?? null)}
            >
                <div className="min-w-0">
                    <p className="truncate text-sm font-semibold">
                        {deal.name}
                    </p>
                    {party && party !== deal.name && (
                        <p className="truncate text-xs text-muted-foreground">
                            {party}
                        </p>
                    )}
                </div>
                <div className="flex items-center justify-between gap-2">
                    <span className="truncate text-base font-semibold tabular-nums">
                        {dealAmount(deal, deal.amount_in_cents) || 'No amount'}
                    </span>
                    {stage && (
                        <span className="truncate rounded-md hue-soft px-2 py-0.5 text-ui font-medium">
                            {stage.name}
                        </span>
                    )}
                </div>
                {stage && (
                    <div aria-hidden className="flex gap-1">
                        {stages.map((status, position) => (
                            <span
                                key={status.id}
                                className={cn(
                                    'h-1 flex-1 rounded-full',
                                    position <= index
                                        ? 'hue-dot'
                                        : 'bg-border-strong',
                                )}
                            />
                        ))}
                    </div>
                )}
                <div className="flex justify-between gap-2 text-xs text-muted-foreground">
                    {stage && (
                        <span>
                            Stage {index + 1} of {stages.length}
                        </span>
                    )}
                    {deal.expected_close_on && (
                        <span className="ml-auto">
                            Closes {formatDay(deal.expected_close_on)}
                        </span>
                    )}
                </div>
            </div>
            <Button variant="outline" className="w-full" asChild>
                <Link href={showDeal(deal.id)}>
                    <ArrowUpRight />
                    View deal
                </Link>
            </Button>
        </Section>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="space-y-3 p-4">
            <h3 className="text-xs font-medium text-muted-foreground">
                {title}
            </h3>
            {children}
        </section>
    );
}

function Nothing({ children }: { children: ReactNode }) {
    return <p className="text-sm text-muted-foreground">{children}</p>;
}

function Fact({
    icon: Icon,
    children,
}: {
    icon: LucideIcon;
    children: ReactNode;
}) {
    return (
        <li className="flex min-w-0 items-center gap-2.5">
            <Icon className="size-4 shrink-0 text-subtle-foreground" />
            {children}
        </li>
    );
}

function Item({
    icon: Icon,
    detail,
    children,
}: {
    icon: LucideIcon;
    detail: string;
    children: ReactNode;
}) {
    return (
        <li className="flex gap-2.5">
            <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground">
                <Icon className="size-4" />
            </span>
            <div className="min-w-0 text-sm">
                <p className="break-words">{children}</p>
                <p className="text-xs text-muted-foreground">{detail}</p>
            </div>
        </li>
    );
}
