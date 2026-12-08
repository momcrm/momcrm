import { router } from '@inertiajs/react';
import { ListTodo, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { DragEvent } from 'react';
import { toast } from 'sonner';
import {
    useChangeLeadStatus,
    useLeadStatuses,
} from '@/components/leads/lead-meta';
import type { LeadChanges } from '@/components/leads/lead-meta';
import { LEAD_LIST_RELOAD } from '@/components/leads/lead-record-table';
import { isLostStatus } from '@/components/lost-reason-dialog';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import { hueStyle } from '@/lib/colors';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import { move, show } from '@/routes/leads';
import type { CustomerOption, LeadListItem } from '@/types';

/**
 * A column per lead status, in the team's order. Dragging a card to another
 * column or place changes its status and order straight away, then saves;
 * a lost status asks why first, and cancelling puts the card back. A failed
 * save reloads the truth.
 */
export default function LeadBoard({
    leads,
    members,
    onAdd,
}: {
    leads: LeadListItem[];
    members: CustomerOption[];
    /** Opens the new-lead dialog in a status; none when the viewer can't add leads. */
    onAdd?: (statusId: string) => void;
}) {
    const [items, setItems] = useState(leads);
    const statuses = useLeadStatuses(...items.map((lead) => lead.status_id));
    const changeStatus = useChangeLeadStatus();
    const [draggingId, setDraggingId] = useState<string | null>(null);
    const [target, setTarget] = useState<{
        statusId: string;
        beforeId: string | null;
    } | null>(null);

    useEffect(() => setItems(leads), [leads]);

    const columns = statuses.map((status) => ({
        ...status,
        leads: items.filter((lead) => lead.status_id === status.id),
    }));

    const save = (
        lead: LeadListItem,
        statusId: string,
        position: number,
        changes: LeadChanges = {},
    ) =>
        router.put(
            move.url(lead.id),
            { ...changes, status_id: statusId, position },
            {
                only: LEAD_LIST_RELOAD,
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    const message = Object.values(errors)[0];

                    if (message) {
                        toast.error(message);
                    }

                    setItems(leads);
                },
            },
        );

    const drop = (statusId: string, beforeId: string | null) => {
        const dragged = items.find((lead) => lead.id === draggingId);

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
            (lead) => lead.status_id === statusId && lead.id !== dragged.id,
        );
        const index = beforeId
            ? Math.max(
                  0,
                  column.findIndex((lead) => lead.id === beforeId),
              )
            : column.length;

        column.splice(index, 0, { ...dragged, status_id: statusId });
        setItems([
            ...items.filter(
                (lead) => lead.status_id !== statusId && lead.id !== dragged.id,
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

    /** An archived status takes no new leads, only reordering its own. */
    const acceptsDrop = (statusId: string, fromStatusId: string | null) =>
        statusId === fromStatusId ||
        !statuses.find((status) => status.id === statusId)?.is_archived;

    const allowDrop =
        (statusId: string, beforeId: string | null) => (event: DragEvent) => {
            const dragged = items.find((lead) => lead.id === draggingId);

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
                                {column.leads.length}
                            </span>
                            {column.is_archived ? (
                                <span className="ml-auto text-xs font-normal text-subtle-foreground">
                                    Archived
                                </span>
                            ) : (
                                canAdd && (
                                    <button
                                        type="button"
                                        onClick={() => onAdd(column.id)}
                                        aria-label={`Add a lead to ${column.name}`}
                                        className="ml-auto flex size-[22px] items-center justify-center rounded-md text-soft-foreground opacity-55 transition-opacity group-hover/col:opacity-100 hover:bg-accent hover:text-foreground"
                                    >
                                        <Plus className="size-3.5" />
                                    </button>
                                )
                            )}
                        </header>
                        <ol className="flex min-h-[60px] flex-col gap-1.5 px-2 pt-1 pb-2">
                            {column.leads.map((lead) => (
                                <li
                                    key={lead.id}
                                    draggable={lead.can.update === true}
                                    onDragStart={(event) => {
                                        event.dataTransfer.effectAllowed =
                                            'move';
                                        setDraggingId(lead.id);
                                    }}
                                    onDragEnd={() => {
                                        setDraggingId(null);
                                        setTarget(null);
                                    }}
                                    onDragOver={allowDrop(column.id, lead.id)}
                                    className={cn(
                                        target?.beforeId === lead.id &&
                                            'relative before:absolute before:inset-x-0.5 before:-top-1 before:h-0.5 before:rounded-full before:bg-primary',
                                    )}
                                >
                                    <LeadCard
                                        lead={lead}
                                        ownerName={
                                            members.find(
                                                (member) =>
                                                    member.id === lead.owner_id,
                                            )?.name ?? null
                                        }
                                        isDragging={draggingId === lead.id}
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
                                    Add lead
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
 * A lead on the board: its name, organisation and email, then when it last
 * changed and who owns it. Opens the lead's page.
 */
function LeadCard({
    lead,
    ownerName,
    isDragging,
}: {
    lead: LeadListItem;
    ownerName: string | null;
    isDragging: boolean;
}) {
    const showsOrganization =
        lead.organization !== null && lead.organization !== lead.name;

    return (
        <button
            type="button"
            onClick={() => router.visit(show.url(lead.id))}
            className={cn(
                'flex w-full flex-col gap-1.5 rounded-lg bg-card px-3 py-2.5 text-left shadow-card transition-shadow hover:shadow-[0_2px_6px_-2px_rgb(0_0_0/0.08),0_0_0_1px_var(--border-strong)]',
                isDragging && 'opacity-35',
            )}
        >
            <span className="text-[13.5px] leading-[1.4] font-[450] break-words">
                {lead.name}
            </span>
            {(showsOrganization || lead.email) && (
                <span className="flex min-w-0 flex-col text-xs text-muted-foreground">
                    {showsOrganization && (
                        <span className="truncate">{lead.organization}</span>
                    )}
                    {lead.email && (
                        <span className="truncate">{lead.email}</span>
                    )}
                </span>
            )}
            <span className="flex min-w-0 items-center gap-2.5 text-xs text-muted-foreground">
                <span title={lead.updated_at ?? undefined}>
                    {timeAgo(lead.updated_at)}
                </span>
                {(lead.open_tasks_count ?? 0) > 0 && (
                    <span
                        className="flex items-center gap-1"
                        title={`${lead.open_tasks_count} open ${lead.open_tasks_count === 1 ? 'task' : 'tasks'}`}
                    >
                        <ListTodo className="size-3.5" />
                        {lead.open_tasks_count}
                    </span>
                )}
                <AssigneeAvatar name={ownerName} className="ml-auto" />
            </span>
        </button>
    );
}
