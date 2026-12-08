import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import { toast } from 'sonner';
import {
    isLostStatus,
    useAskLostReason,
} from '@/components/lost-reason-dialog';
import { ChoiceTag, liveOrInUse } from '@/components/tickets/ticket-meta';
import { formatCents } from '@/lib/money';
import { patch } from '@/routes/deals';
import type {
    Choice,
    CustomFieldValues,
    Deal,
    DealListItem,
    Paginated,
} from '@/types';

/** The fields a change to a deal can send, as the server names them. */
export type DealChanges = Partial<
    Pick<
        Deal,
        | 'name'
        | 'customer_id'
        | 'contact_id'
        | 'amount_in_cents'
        | 'currency'
        | 'probability'
        | 'expected_close_on'
        | 'status_id'
        | 'source_id'
        | 'owner_id'
        | 'lost_reason_id'
        | 'lost_notes'
    >
> & { custom_fields?: CustomFieldValues };

/** What a deal's page reloads after a change. */
const DEAL_PAGE_RELOAD = ['deal', 'activity', 'customFieldLabels'];

/**
 * The amount weighted by its probability, as the server works it out.
 */
export function weightedAmount(
    amountInCents: number | null,
    probability: number | null,
): number | null {
    return amountInCents === null || probability === null
        ? null
        : Math.floor((amountInCents * probability) / 100);
}

/**
 * Saves a change to a deal. A page holding `deals` (the list) or `deal`
 * (its own page) shows it at once and goes back to what it was if the
 * server turns it down. `shown` is what the server works out, such as the
 * company's name; `labels` names the records a changed record link points
 * at.
 */
export function saveDeal(
    deal: Deal,
    changes: DealChanges,
    shown: Partial<DealListItem> = {},
    labels: Record<string, string> = {},
): void {
    router
        .optimistic<{
            deals?: Paginated<DealListItem>;
            deal?: Deal;
            customFieldLabels?: Record<string, string>;
        }>((props) => {
            const apply = <T extends Deal>(row: T): T => {
                const next = {
                    ...row,
                    ...changes,
                    ...shown,
                    custom_fields: {
                        ...row.custom_fields,
                        ...changes.custom_fields,
                    },
                };

                return {
                    ...next,
                    weighted_amount_in_cents: weightedAmount(
                        next.amount_in_cents,
                        next.probability,
                    ),
                };
            };

            return {
                ...(props.deals && {
                    deals: {
                        ...props.deals,
                        data: props.deals.data.map((row) =>
                            row.id === deal.id
                                ? {
                                      ...apply(row),
                                      custom_field_labels: {
                                          ...row.custom_field_labels,
                                          ...labels,
                                      },
                                  }
                                : row,
                        ),
                    },
                }),
                ...(props.deal?.id === deal.id && {
                    deal: apply(props.deal),
                    customFieldLabels: {
                        ...props.customFieldLabels,
                        ...labels,
                    },
                }),
            };
        })
        .patch(patch.url(deal.id), changes, {
            only: ['deals', ...DEAL_PAGE_RELOAD],
            // One save mustn't cancel the one before it.
            async: true,
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => {
                const message = Object.values(errors)[0];

                if (message) {
                    toast.error(message);
                }
            },
        });
}

/** A deal's amount in its currency; nothing when it has none. */
export function dealAmount(
    deal: Pick<Deal, 'currency'>,
    cents: number | null,
): string {
    return formatCents(cents, deal.currency ?? undefined);
}

/** The team's deal statuses, live or in use by `inUseIds`, in order. */
export function useDealStatuses(...inUseIds: (string | null)[]): Choice[] {
    return liveOrInUse(usePage().props.choices?.deal_status ?? [], inUseIds);
}

/** The team's lead sources, which deals share. */
export function useDealSources(...inUseIds: (string | null)[]): Choice[] {
    return liveOrInUse(usePage().props.choices?.lead_source ?? [], inUseIds);
}

/**
 * A choice of the deal's (status, source or lost reason) as a dot and its
 * name; nothing when there is none.
 */
export function DealChoice({
    choices,
    choiceId,
}: {
    choices: Choice[];
    choiceId: string | null;
}) {
    const choice = choices.find((candidate) => candidate.id === choiceId);

    return choice ? (
        <ChoiceTag choice={choice} className="truncate text-soft-foreground" />
    ) : null;
}

type ChangeStatusOptions = {
    /** Called instead of saving, as a board does to move the card too. */
    onConfirm?: (changes: DealChanges) => void;
    onCancel?: () => void;
};

/**
 * Moves a deal to a status, asking why first when the status means the
 * deal was lost. The status's probability is shown at once, as the server
 * sets it. Needs LostReasonProvider above it.
 */
export function useChangeDealStatus(): (
    deal: Deal,
    statusId: string,
    options?: ChangeStatusOptions,
) => void {
    const ask = useAskLostReason();
    const statuses = useDealStatuses();

    return useCallback(
        (deal, statusId, options = {}) => {
            const probability = statuses.find(
                (status) => status.id === statusId,
            )?.probability;
            const save = (changes: DealChanges) =>
                options.onConfirm
                    ? options.onConfirm(changes)
                    : saveDeal(
                          deal,
                          changes,
                          probability == null ? {} : { probability },
                      );

            if (!isLostStatus(statuses, statusId)) {
                save({ status_id: statusId });

                return;
            }

            ask({
                name: deal.name,
                noun: 'deal',
                reasonId: deal.lost_reason_id,
                notes: deal.lost_notes,
                onConfirm: (changes) =>
                    save({ status_id: statusId, ...changes }),
                onCancel: options.onCancel,
            });
        },
        [ask, statuses],
    );
}
