import { router, usePage } from '@inertiajs/react';
import { useCallback } from 'react';
import { toast } from 'sonner';
import {
    isLostStatus,
    useAskLostReason,
} from '@/components/lost-reason-dialog';
import { ChoiceTag, liveOrInUse } from '@/components/tickets/ticket-meta';
import { patch } from '@/routes/leads';
import type {
    Choice,
    CustomFieldValues,
    Lead,
    LeadListItem,
    Paginated,
} from '@/types';

/** The fields a change to a lead can send, as the server names them. */
export type LeadChanges = Partial<
    Pick<
        Lead,
        | 'first_name'
        | 'last_name'
        | 'email'
        | 'mobile_phone'
        | 'phone'
        | 'job_title'
        | 'organization'
        | 'website'
        | 'employees'
        | 'annual_revenue_in_cents'
        | 'industry'
        | 'status_id'
        | 'source_id'
        | 'owner_id'
        | 'lost_reason_id'
        | 'lost_notes'
    >
> & { custom_fields?: CustomFieldValues };

/** What a lead's page reloads after a change. */
const LEAD_PAGE_RELOAD = [
    'lead',
    'activity',
    'customFieldLabels',
    'emailPreference',
];

/**
 * Saves a change to a lead. A page holding `leads` (the list) or `lead`
 * (its own page) shows it at once and goes back to what it was if the
 * server turns it down. `shown` is what the server works out, such as the
 * lead's name; `labels` names the records a changed record link points at.
 */
export function saveLead(
    lead: Lead,
    changes: LeadChanges,
    shown: Partial<LeadListItem> = {},
    labels: Record<string, string> = {},
): void {
    router
        .optimistic<{
            leads?: Paginated<LeadListItem>;
            lead?: Lead;
            customFieldLabels?: Record<string, string>;
        }>((props) => {
            const apply = <T extends Lead>(row: T): T => ({
                ...row,
                ...changes,
                ...shown,
                custom_fields: {
                    ...row.custom_fields,
                    ...changes.custom_fields,
                },
            });

            return {
                ...(props.leads && {
                    leads: {
                        ...props.leads,
                        data: props.leads.data.map((row) =>
                            row.id === lead.id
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
                ...(props.lead?.id === lead.id && {
                    lead: apply(props.lead),
                    customFieldLabels: {
                        ...props.customFieldLabels,
                        ...labels,
                    },
                }),
            };
        })
        .patch(patch.url(lead.id), changes, {
            only: ['leads', ...LEAD_PAGE_RELOAD],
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

/**
 * The person's name as typed, or what the lead is otherwise called.
 */
export function leadName(
    firstName: string | null,
    lastName: string | null,
    lead: Pick<Lead, 'organization' | 'email'>,
): string {
    return (
        [firstName, lastName].filter(Boolean).join(' ') ||
        lead.organization ||
        lead.email ||
        'Unnamed lead'
    );
}

/** The team's lead statuses, live or in use by `inUseIds`, in order. */
export function useLeadStatuses(...inUseIds: (string | null)[]): Choice[] {
    return liveOrInUse(usePage().props.choices?.lead_status ?? [], inUseIds);
}

export function useLeadSources(...inUseIds: (string | null)[]): Choice[] {
    return liveOrInUse(usePage().props.choices?.lead_source ?? [], inUseIds);
}

/**
 * A choice of the lead's (status, source or lost reason) as a dot and its
 * name; nothing when there is none.
 */
export function LeadChoice({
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
    onConfirm?: (changes: LeadChanges) => void;
    onCancel?: () => void;
};

/**
 * Moves a lead to a status, asking why first when the status means the
 * lead was lost. Needs LostReasonProvider above it.
 */
export function useChangeLeadStatus(): (
    lead: Lead,
    statusId: string,
    options?: ChangeStatusOptions,
) => void {
    const ask = useAskLostReason();
    const statuses = useLeadStatuses();

    return useCallback(
        (lead, statusId, options = {}) => {
            const save = (changes: LeadChanges) =>
                options.onConfirm
                    ? options.onConfirm(changes)
                    : saveLead(lead, changes);

            if (!isLostStatus(statuses, statusId)) {
                save({ status_id: statusId });

                return;
            }

            ask({
                name: lead.name,
                noun: 'lead',
                reasonId: lead.lost_reason_id,
                notes: lead.lost_notes,
                onConfirm: (changes) =>
                    save({ status_id: statusId, ...changes }),
                onCancel: options.onCancel,
            });
        },
        [ask, statuses],
    );
}
