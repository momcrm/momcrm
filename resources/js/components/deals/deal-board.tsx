import { router } from '@inertiajs/react';
import { ListTodo, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { DragEvent } from 'react';
import { toast } from 'sonner';
import {
    dealAmount,
    useChangeDealStatus,
    useDealStatuses,
} from '@/components/deals/deal-meta';
import type { DealChanges } from '@/components/deals/deal-meta';
import { DEAL_LIST_RELOAD } from '@/components/deals/deal-record-table';
import { isLostStatus } from '@/components/lost-reason-dialog';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import { hueStyle } from '@/lib/colors';
import { formatDay } from '@/lib/dates';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import { move, show } from '@/routes/deals';
import type { CustomerOption, DealListItem } from '@/types';

/**
 * A column per deal status, in the team's order. Dragging a card to another
 * column or place changes its status and order straight away, then saves;
 * a lost status asks why first, and cancelling puts the card back. A failed
 * save reloads the truth.
 */
export default function DealBoard({
    deals,
    members,
    onAdd,
}: {
    deals: DealListItem[];
    members: CustomerOption[];
    /** Opens the new-deal dialog in a status; none when the viewer can't add deals. */
    onAdd?: (statusId: string) => void;
}) {
    const [items, setItems] = useState(deals);
    const statuses = useDealStatuses(...items.map((deal) => deal.status_id));
    const changeStatus = useChangeDealStatus();
    const [draggingId, setDraggingId] = useState<string | null>(null);
    const [target, setTarget] = useState<{
        statusId: string;
        beforeId: string | null;
    } | null>(null);

    useEffect(() => setItems(deals), [deals]);

    const columns = statuses.map((status) => ({
        ...status,
        deals: items.filter((deal) => deal.status_id === status.id),
    }));

    const save = (
        deal: DealListItem,
        statusId: string,
        position: number,
        changes: DealChanges = {},
    ) =>
        router.put(
            move.url(deal.id),
            { ...changes, status_id: statusId, position },
            {
                only: DEAL_LIST_RELOAD,
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    const message = Object.values(errors)[0];

                    if (message) {
                        toast.error(message);
                    }

                    setItems(deals);
                },
            },
        );

    const drop = (statusId: string, beforeId: string | null) => {
        const dragged = items.find((deal) => deal.id === draggingId);

        setDraggingId(null);
        setTarget(null);

        if (
            !dragged ||
            dragged.id === beforeId ||
            !acceptsDrop(statusId, dragged.status_id)
        ) {
            return;
        }

        const column = items.filter(
            (deal) => deal.status_id === statusId && deal.id !== dragged.id,
        );
        const index = beforeId
            ? Math.max(
                  0,
                  column.findIndex((deal) => deal.id === beforeId),
              )
            : column.length;

        column.splice(index, 0, { ...dragged, status_id: statusId });
        setItems([
            ...items.filter(
                (deal) => deal.status_id !== statusId && deal.id !== dragged.id,
            ),
            ...column,
        ]);

        if (statusId === dragged.status_id) {
            save(dragged, statusId, index);

            return;
        }

        changeStatus(dragged, statusId, {
            onConfirm: (changes) => save(dragged, statusId, index, changes),
            onCancel: () => setItems(items),
        });
    };

    /** An archived status takes no new deals, only reordering its own. */
    const acceptsDrop = (statusId: string, fromStatusId: string | null) =>
        statusId === fromStatusId ||
        !statuses.find((status) => status.id === statusId)?.is_archived;

    const allowDrop =
        (statusId: string, beforeId: string | null) => (event: DragEvent) => {
            const dragged = items.find((deal) => deal.id === draggingId);

            if (!dragged || !acceptsDrop(statusId, dragged.status_id)) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            if (target?.statusId !== statusId || target.beforeId !== beforeId) {
                setTarget({ statusId, beforeId });
            }
        };

    return (
        <div className="flex min-h-[60vh] flex-[1_1_0px] items-start gap-3 overflow-x-auto px-4 pt-3.5 pb-6 after:flex-[0_0_8px] after:content-[''] md:px-6">
            {columns.map((column) => {
                const canAdd =
                    onAdd &&
                    !column.is_archived &&
                    !isLostStatus(statuses, column.id);

                return (
                    <section
                        key={column.id}
                        aria-label={column.name}
                        onDragOver={allowDrop(column.id, null)}
                        onDrop={(event) => {
                            event.preventDefault();
                            drop(column.id, target?.beforeId ?? null);
                        }}
                        className={cn(
                            'group/col flex w-[284px] shrink-0 flex-col rounded-[10px] border border-divider bg-sunken',
                            target?.statusId === column.id &&
                                'border-primary/40 bg-[color-mix(in_srgb,var(--primary)_6%,var(--sunken))]',
                        )}
                    >
                        <header
                            className="flex min-h-[38px] items-center gap-[7px] pt-2.5 pr-2 pb-1.5 pl-3 text-[12.5px] font-semibold"
                            style={hueStyle(column.hue)}
                        >
                            <span className="size-2 shrink-0 rounded-full hue-dot" />
                            {column.name}
                            <span className="font-medium text-muted-foreground">
                                {column.deals.length}
                            </span>
                            {columnTotal(column.deals) && (
                                <span className="truncate font-normal text-muted-foreground tabular-nums">
                                    · {columnTotal(column.deals)}
                                </span>
                            )}
                            {column.is_archived ? (
                                <span className="ml-auto text-xs font-normal text-subtle-foreground">
                                    Archived
                                </span>
                            ) : (
                                canAdd && (
                                    <button
                                        type="button"
                                        onClick={() => onAdd(column.id)}
                                        aria-label={`Add a deal to ${column.name}`}
                                        className="ml-auto flex size-[22px] items-center justify-center rounded-md text-soft-foreground opacity-55 transition-opacity group-hover/col:opacity-100 hover:bg-accent hover:text-foreground"
                                    >
                                        <Plus className="size-3.5" />
                                    </button>
                                )
                            )}
                        </header>
                        <ol className="flex min-h-[60px] flex-col gap-1.5 px-2 pt-1 pb-2">
                            {column.deals.map((deal) => (
                                <li
                                    key={deal.id}
                                    draggable={deal.can.update === true}
                                    onDragStart={(event) => {
                                        event.dataTransfer.effectAllowed =
                                            'move';
                                        setDraggingId(deal.id);
                                    }}
                                    onDragEnd={() => {
                                        setDraggingId(null);
                                        setTarget(null);
                                    }}
                                    onDragOver={allowDrop(column.id, deal.id)}
                                    className={cn(
                                        target?.beforeId === deal.id &&
                                            'relative before:absolute before:inset-x-0.5 before:-top-1 before:h-0.5 before:rounded-full before:bg-primary',
                                    )}
                                >
                                    <DealCard
                                        deal={deal}
                                        ownerName={
                                            members.find(
                                                (member) =>
                                                    member.id === deal.owner_id,
                                            )?.name ?? null
                                        }
                                        isDragging={draggingId === deal.id}
                                    />
                                </li>
                            ))}
                        </ol>
                        {canAdd && (
                            <div className="px-2 pb-2">
                                <button
                                    type="button"
                                    onClick={() => onAdd(column.id)}
                                    className="flex h-[30px] w-full items-center gap-1.5 rounded-md px-2 text-left text-[12.5px] text-muted-foreground hover:bg-accent hover:text-foreground"
                                >
                                    <Plus className="size-3.5" />
                                    Add deal
                                </button>
                            </div>
                        )}
                    </section>
                );
            })}
        </div>
    );
}

/**
 * A deal on the board: its name, company, amount and probability, then
 * when it is expected to close and who owns it. Opens the deal's page.
 */
function DealCard({
    deal,
    ownerName,
    isDragging,
}: {
    deal: DealListItem;
    ownerName: string | null;
    isDragging: boolean;
}) {
    const party = deal.customer_name ?? deal.contact_name;

    return (
        <button
            type="button"
            onClick={() => router.visit(show.url(deal.id))}
            className={cn(
                'flex w-full flex-col gap-1.5 rounded-lg bg-card px-3 py-2.5 text-left shadow-card transition-shadow hover:shadow-[0_2px_6px_-2px_rgb(0_0_0/0.08),0_0_0_1px_var(--border-strong)]',
                isDragging && 'opacity-35',
            )}
        >
            <span className="text-[13.5px] leading-[1.4] font-[450] break-words">
                {deal.name}
            </span>
            {party && party !== deal.name && (
                <span className="truncate text-xs text-muted-foreground">
                    {party}
                </span>
            )}
            {deal.amount_in_cents !== null && (
                <span className="flex items-baseline gap-1.5 text-[13px] tabular-nums">
                    {dealAmount(deal, deal.amount_in_cents)}
                    {deal.probability !== null && (
                        <span className="text-xs text-muted-foreground">
                            {deal.probability}%
                        </span>
                    )}
                </span>
            )}
            <span className="flex min-w-0 items-center gap-2.5 text-xs text-muted-foreground">
                {deal.expected_close_on ? (
                    <span title="Expected close">
                        {formatDay(deal.expected_close_on)}
                    </span>
                ) : (
                    <span title={deal.updated_at ?? undefined}>
                        {timeAgo(deal.updated_at)}
                    </span>
                )}
                {(deal.open_tasks_count ?? 0) > 0 && (
                    <span
                        className="flex items-center gap-1"
                        title={`${deal.open_tasks_count} open ${deal.open_tasks_count === 1 ? 'task' : 'tasks'}`}
                    >
                        <ListTodo className="size-3.5" />
                        {deal.open_tasks_count}
                    </span>
                )}
                <AssigneeAvatar name={ownerName} className="ml-auto" />
            </span>
        </button>
    );
}

/**
 * What a column's deals add up to, when they share one currency.
 */
function columnTotal(deals: DealListItem[]): string | null {
    const priced = deals.filter((deal) => deal.amount_in_cents !== null);
    const currencies = new Set(priced.map((deal) => deal.currency));

    if (priced.length === 0 || currencies.size !== 1) {
        return null;
    }

    return dealAmount(
        priced[0],
        priced.reduce((sum, deal) => sum + (deal.amount_in_cents ?? 0), 0),
    );
}
