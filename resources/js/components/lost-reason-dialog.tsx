import { usePage } from '@inertiajs/react';
import {
    createContext,
    useCallback,
    useContext,
    useMemo,
    useState,
} from 'react';
import type { ReactNode } from 'react';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { liveOrInUse } from '@/components/tickets/ticket-meta';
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
import type { Choice } from '@/types';

/** Why a lead or deal was lost, as the server names the fields. */
export type LostReasonChanges = {
    lost_reason_id: string;
    lost_notes: string | null;
};

export type LostReasonRequest = {
    /** What was lost, as the dialog names it: "Acme Pty Ltd". */
    name: string;
    /** What kind of thing it is, for the dialog's messages. */
    noun: 'lead' | 'deal';
    /** The reason and notes it has already, to start from. */
    reasonId: string | null;
    notes: string | null;
    onConfirm: (changes: LostReasonChanges) => void;
    onCancel?: () => void;
};

const LostReasonContext = createContext<
    ((request: LostReasonRequest) => void) | null
>(null);

/** The team's lost reasons, live or in use by `inUseIds`, in order. */
export function useLostReasons(...inUseIds: (string | null)[]): Choice[] {
    return liveOrInUse(usePage().props.choices?.lost_reason ?? [], inUseIds);
}

/** Whether a lead or deal status means it was given up. */
export function isLostStatus(
    statuses: Choice[],
    statusId: string | null,
): boolean {
    return (
        statuses.find((status) => status.id === statusId)?.category === 'lost'
    );
}

/**
 * Asks why a lead or deal was lost. Needs LostReasonProvider above it.
 */
export function useAskLostReason(): (request: LostReasonRequest) => void {
    const ask = useContext(LostReasonContext);

    if (!ask) {
        throw new Error(
            'useAskLostReason must be used inside LostReasonProvider.',
        );
    }

    return ask;
}

/**
 * Holds the dialog that asks why a lead or deal was lost: a reason from
 * the team's list, and notes, which "Other" needs.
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
                            ? `Say why ${request.name} was given up, so you can learn from it later.`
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
    const reasons = useLostReasons(request.reasonId);
    const [reasonId, setReasonId] = useState(request.reasonId ?? '');
    const [notes, setNotes] = useState(request.notes ?? '');
    const [error, setError] = useState<string | null>(null);
    const isOther =
        reasons.find((reason) => reason.id === reasonId)?.name === 'Other';

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();

                if (reasonId === '') {
                    setError(`Choose why the ${request.noun} was lost.`);

                    return;
                }

                if (isOther && notes.trim() === '') {
                    setError(`Say why the ${request.noun} was lost.`);

                    return;
                }

                request.onConfirm({
                    lost_reason_id: reasonId,
                    lost_notes: notes.trim() || null,
                });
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
