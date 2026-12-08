import { router, usePage } from '@inertiajs/react';
import {
    createContext,
    useCallback,
    useContext,
    useMemo,
    useState,
} from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { ChoiceTag, liveOrInUse } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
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
const LEAD_PAGE_RELOAD = ['lead', 'activity', 'customFieldLabels'];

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

export function useLostReasons(...inUseIds: (string | null)[]): Choice[] {
    return liveOrInUse(usePage().props.choices?.lost_reason ?? [], inUseIds);
}

/** Whether a lead status means the lead was given up. */
export function isLostStatus(
    statuses: Choice[],
    statusId: string | null,
): boolean {
    return (
        statuses.find((status) => status.id === statusId)?.category === 'lost'
    );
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

type LostReasonRequest = {
    lead: Lead;
    statusId: string;
    /** Called instead of saving, as a board does to move the card too. */
    onConfirm?: (changes: LeadChanges) => void;
    onCancel?: () => void;
};

const LostReasonContext = createContext<
    ((request: LostReasonRequest) => void) | null
>(null);

/**
 * Moves a lead to a status, asking why first when the status means the
 * lead was lost. Needs LostReasonProvider above it.
 */
export function useChangeLeadStatus(): (
    lead: Lead,
    statusId: string,
    options?: Pick<LostReasonRequest, 'onConfirm' | 'onCancel'>,
) => void {
    const ask = useContext(LostReasonContext);
    const statuses = useLeadStatuses();

    if (!ask) {
        throw new Error(
            'useChangeLeadStatus must be used inside LostReasonProvider.',
        );
    }

    return useCallback(
        (lead, statusId, options = {}) => {
            if (isLostStatus(statuses, statusId)) {
                ask({ lead, statusId, ...options });

                return;
            }

            const changes = { status_id: statusId };

            if (options.onConfirm) {
                options.onConfirm(changes);
            } else {
                saveLead(lead, changes);
            }
        },
        [ask, statuses],
    );
}

/**
 * Holds the dialog that asks why a lead was lost: a reason from the team's
 * list, and notes, which "Other" needs.
 */
export function LostReasonProvider({ children }: { children: ReactNode }) {
    const [request, setRequest] = useState<LostReasonRequest | null>(null);
    const [askCount, setAskCount] = useState(0);
    const ask = useCallback((next: LostReasonRequest) => {
        setRequest(next);
        setAskCount((count) => count + 1);
    }, []);
    const context = useMemo(() => ask, [ask]);

    return (
        <LostReasonContext.Provider value={context}>
            {children}
            <Dialog
                open={request !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        request?.onCancel?.();
                        setRequest(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>Why was it lost?</DialogTitle>
                    <DialogDescription>
                        {request
                            ? `Say why ${request.lead.name} was given up, so you can learn from it later.`
                            : null}
                    </DialogDescription>
                    {request && (
                        <LostReasonForm
                            key={askCount}
                            request={request}
                            onDone={() => setRequest(null)}
                            onCancel={() => {
                                request.onCancel?.();
                                setRequest(null);
                            }}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </LostReasonContext.Provider>
    );
}

function LostReasonForm({
    request,
    onDone,
    onCancel,
}: {
    request: LostReasonRequest;
    onDone: () => void;
    onCancel: () => void;
}) {
    const reasons = useLostReasons(request.lead.lost_reason_id);
    const [reasonId, setReasonId] = useState(request.lead.lost_reason_id ?? '');
    const [notes, setNotes] = useState(request.lead.lost_notes ?? '');
    const [error, setError] = useState<string | null>(null);
    const isOther =
        reasons.find((reason) => reason.id === reasonId)?.name === 'Other';

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();

                if (reasonId === '') {
                    setError('Choose why the lead was lost.');

                    return;
                }

                if (isOther && notes.trim() === '') {
                    setError('Say why the lead was lost.');

                    return;
                }

                const changes: LeadChanges = {
                    status_id: request.statusId,
                    lost_reason_id: reasonId,
                    lost_notes: notes.trim() || null,
                };

                if (request.onConfirm) {
                    request.onConfirm(changes);
                } else {
                    saveLead(request.lead, changes);
                }

                onDone();
            }}
            className="space-y-5"
        >
            <DialogBody className="space-y-4">
                <FormField
                    id="lost-reason"
                    label="Reason"
                    error={error ?? undefined}
                >
                    <NativeSelect
                        id="lost-reason"
                        value={reasonId}
                        onChange={(event) => {
                            setReasonId(event.target.value);
                            setError(null);
                        }}
                        autoFocus
                    >
                        <option value="" disabled>
                            Choose a reason
                        </option>
                        {reasons.map((reason) => (
                            <option key={reason.id} value={reason.id}>
                                {reason.name}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <FormField
                    id="lost-notes"
                    label={isOther ? 'Notes' : 'Notes (optional)'}
                >
                    <Textarea
                        id="lost-notes"
                        value={notes}
                        onChange={(event) => {
                            setNotes(event.target.value);
                            setError(null);
                        }}
                        rows={3}
                        placeholder="What happened?"
                    />
                </FormField>
            </DialogBody>
            <DialogFooter>
                <Button type="button" variant="ghost" onClick={onCancel}>
                    Cancel
                </Button>
                <Button type="submit">Mark as lost</Button>
            </DialogFooter>
        </form>
    );
}
