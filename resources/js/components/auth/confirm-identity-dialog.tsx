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

type ConfirmationStatus = {
    confirmed: boolean;
    methods: ConfirmationMethods;
    email: string;
};

type Request = ConfirmationStatus & {
    answer: (isConfirmed: boolean) => void;
};

const ConfirmIdentityContext = createContext<(() => Promise<boolean>) | null>(
    null,
);

/**
 * Asks someone to confirm it's them, unless they did in the last few minutes,
 * and says whether they have. Ask before a request the server only takes
 * from someone who confirmed. Needs ConfirmIdentityProvider above it.
 */
export function useConfirmIdentity(): () => Promise<boolean> {
    const confirmIdentity = useContext(ConfirmIdentityContext);

    if (!confirmIdentity) {
        throw new Error(
            'useConfirmIdentity must be used inside ConfirmIdentityProvider.',
        );
    }

    return confirmIdentity;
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

    const confirmIdentity = useCallback(async (): Promise<boolean> => {
        try {
            const status = await fetchStatus.current(
                ShowConfirmationStatusController.url(),
            );

            return (
                status.confirmed ||
                (await new Promise<boolean>((answer) =>
                    setRequest({ ...status, answer }),
                ))
            );
        } catch {
            toast.error("Couldn't check that it's you. Try again.");

            return false;
        }
    }, []);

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
                        You won't be asked again for a few minutes.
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
