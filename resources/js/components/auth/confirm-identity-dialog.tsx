import { useHttp } from '@inertiajs/react';
import {
    createContext,
    useCallback,
    useContext,
    useRef,
    useState,
} from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import ShowConfirmationStatusController from '@/actions/App/Auth/Controllers/ShowConfirmationStatusController';
import ConfirmIdentity from '@/components/auth/confirm-identity';
import type { ConfirmationMethods } from '@/components/auth/confirm-identity';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';

/**
 * What they confirm it for. A team decides how long that lasts for its
 * secrets, the server for everything else.
 */
type Purpose = 'account' | 'secrets';

type ConfirmationStatus = {
    confirmed: boolean;
    /** How long it lasts, such as "10 minutes". */
    duration: string;
    methods: ConfirmationMethods;
    email: string;
};

type Request = ConfirmationStatus & {
    purpose: Purpose;
    answer: (isConfirmed: boolean) => void;
};

const ConfirmIdentityContext = createContext<
    ((purpose: Purpose) => Promise<boolean>) | null
>(null);

/**
 * Asks someone to confirm it's them, unless they did in the last few minutes,
 * and says whether they have. Ask before a request the server only takes
 * from someone who confirmed. Needs ConfirmIdentityProvider above it.
 */
export function useConfirmIdentity(
    purpose: Purpose = 'account',
): () => Promise<boolean> {
    const confirmIdentity = useContext(ConfirmIdentityContext);

    if (!confirmIdentity) {
        throw new Error(
            'useConfirmIdentity must be used inside ConfirmIdentityProvider.',
        );
    }

    return () => confirmIdentity(purpose);
}

/**
 * Holds the dialog that asks someone to confirm it's them, over whatever
 * they were doing.
 */
export function ConfirmIdentityProvider({ children }: { children: ReactNode }) {
    const { get } = useHttp<Record<string, never>, ConfirmationStatus>();
    const fetchStatus = useRef(get);
    fetchStatus.current = get;
    const [request, setRequest] = useState<Request | null>(null);

    const confirmIdentity = useCallback(
        async (purpose: Purpose): Promise<boolean> => {
            try {
                const status = await fetchStatus.current(
                    ShowConfirmationStatusController.url({
                        query: { purpose },
                    }),
                );

                return (
                    status.confirmed ||
                    (await new Promise<boolean>((answer) =>
                        setRequest({ ...status, purpose, answer }),
                    ))
                );
            } catch {
                toast.error("Couldn't check that it's you. Try again.");

                return false;
            }
        },
        [],
    );

    const finish = (isConfirmed: boolean) => {
        request?.answer(isConfirmed);
        setRequest(null);
    };

    return (
        <ConfirmIdentityContext.Provider value={confirmIdentity}>
            {children}
            <Dialog
                open={request !== null}
                onOpenChange={(open) => !open && finish(false)}
            >
                <DialogContent className="sm:max-w-sm">
                    <DialogTitle>Confirm it's you</DialogTitle>
                    <DialogDescription>
                        {request &&
                            (request.purpose === 'secrets'
                                ? `You can then reveal secrets for ${request.duration} without being asked again.`
                                : `You won't be asked again for ${request.duration}.`)}
                    </DialogDescription>
                    <DialogBody>
                        {request && (
                            <ConfirmIdentity
                                methods={request.methods}
                                email={request.email}
                                onConfirmed={() => finish(true)}
                            />
                        )}
                    </DialogBody>
                </DialogContent>
            </Dialog>
        </ConfirmIdentityContext.Provider>
    );
}
