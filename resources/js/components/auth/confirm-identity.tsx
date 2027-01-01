import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import ConfirmWithAuthenticatorController from '@/actions/App/Auth/Controllers/ConfirmWithAuthenticatorController';
import ConfirmWithCodeController from '@/actions/App/Auth/Controllers/ConfirmWithCodeController';
import SendConfirmationCodeController from '@/actions/App/Auth/Controllers/SendConfirmationCodeController';
import {
    index as passkeyOptions,
    store as passkeyStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import CodeInput, { CODE_LENGTH } from '@/components/auth/code-input';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { isTooManyRequests } from '@/lib/http-errors';
import { store as passwordStore } from '@/routes/password/confirm';

/** The ways the server lets this person confirm it's them. */
export type ConfirmationMethods = {
    passkey: boolean;
    authenticator: boolean;
    emailed_code: boolean;
    /** Only on an install that doesn't send email yet. */
    password: boolean;
};

function toastFailure(error: unknown) {
    toast.error(
        isTooManyRequests(error)
            ? 'Too many tries. Wait a while, then try again.'
            : "Couldn't check that. Try again.",
    );
}

function ConfirmButton({
    processing,
    disabled,
}: {
    processing: boolean;
    disabled: boolean;
}) {
    return (
        <Button
            className="w-full"
            disabled={processing || disabled}
            data-test="confirm-identity-button"
        >
            {processing && <Spinner />}
            Confirm
        </Button>
    );
}

function SwitchMethod({
    onClick,
    children,
}: {
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            className="w-full text-center text-sm text-muted-foreground underline-offset-4 hover:underline"
        >
            {children}
        </button>
    );
}

function WithEmailedCode({
    email,
    onConfirmed,
}: {
    email: string;
    onConfirmed: () => void;
}) {
    const sending = useHttp();
    const checking = useHttp({ code: '' });
    const [isSent, setIsSent] = useState(false);

    const send = () =>
        void sending
            .post(SendConfirmationCodeController.url())
            .then(() => setIsSent(true))
            .catch(toastFailure);

    return (
        <div className="flex flex-col gap-4">
            <p className="text-center text-sm text-muted-foreground">
                {isSent ? 'We emailed a code to ' : "We'll email a code to "}
                <span className="font-medium text-foreground">{email}</span>.
            </p>
            <Button
                type="button"
                variant="outline"
                className="w-full"
                disabled={sending.processing}
                onClick={send}
            >
                {sending.processing && <Spinner />}
                {isSent ? 'Send a new code' : 'Email me a code'}
            </Button>
            <form
                className="flex flex-col gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    void checking
                        .post(ConfirmWithCodeController.url(), {
                            onSuccess: onConfirmed,
                            onError: () => checking.setData('code', ''),
                        })
                        .catch(toastFailure);
                }}
            >
                <CodeInput
                    value={checking.data.code}
                    onChange={(code) => checking.setData('code', code)}
                />
                <InputError
                    className="text-center"
                    message={checking.errors.code}
                />
                <ConfirmButton
                    processing={checking.processing}
                    disabled={checking.data.code.length < CODE_LENGTH}
                />
            </form>
        </div>
    );
}

function WithAuthenticator({ onConfirmed }: { onConfirmed: () => void }) {
    const http = useHttp({ code: '', recovery_code: '' });
    const [usesRecoveryCode, setUsesRecoveryCode] = useState(false);

    return (
        <form
            className="flex flex-col gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                void http
                    .post(ConfirmWithAuthenticatorController.url(), {
                        onSuccess: onConfirmed,
                        onError: () => http.setData('code', ''),
                    })
                    .catch(toastFailure);
            }}
        >
            {usesRecoveryCode ? (
                <div className="grid gap-2">
                    <Label htmlFor="recovery_code">Recovery code</Label>
                    <Input
                        id="recovery_code"
                        value={http.data.recovery_code}
                        onChange={(event) =>
                            http.setData('recovery_code', event.target.value)
                        }
                        autoComplete="off"
                        autoFocus
                    />
                    <InputError message={http.errors.recovery_code} />
                </div>
            ) : (
                <>
                    <p className="text-center text-sm text-muted-foreground">
                        Enter the code your authenticator app shows.
                    </p>
                    <CodeInput
                        value={http.data.code}
                        onChange={(code) => http.setData('code', code)}
                    />
                    <InputError
                        className="text-center"
                        message={http.errors.code}
                    />
                </>
            )}
            <ConfirmButton
                processing={http.processing}
                disabled={
                    usesRecoveryCode
                        ? http.data.recovery_code.trim() === ''
                        : http.data.code.length < CODE_LENGTH
                }
            />
            <SwitchMethod
                onClick={() => {
                    http.setData({ code: '', recovery_code: '' });
                    http.clearErrors();
                    setUsesRecoveryCode(!usesRecoveryCode);
                }}
            >
                {usesRecoveryCode
                    ? 'Use my authenticator app instead'
                    : 'Use a recovery code instead'}
            </SwitchMethod>
        </form>
    );
}

function WithPassword({ onConfirmed }: { onConfirmed: () => void }) {
    const http = useHttp({ password: '' });

    return (
        <form
            className="flex flex-col gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                void http
                    .post(passwordStore.url(), {
                        onSuccess: onConfirmed,
                        onError: () => http.setData('password', ''),
                    })
                    .catch(toastFailure);
            }}
        >
            <div className="grid gap-2">
                <Label htmlFor="confirm-password">Password</Label>
                <PasswordInput
                    id="confirm-password"
                    value={http.data.password}
                    onChange={(event) =>
                        http.setData('password', event.target.value)
                    }
                    autoComplete="current-password"
                    autoFocus
                />
                <InputError message={http.errors.password} />
            </div>
            <ConfirmButton
                processing={http.processing}
                disabled={http.data.password === ''}
            />
        </form>
    );
}

/**
 * Asks someone signed in to confirm it's them, in whichever ways their
 * account allows: a passkey, their authenticator app or an emailed code.
 */
export default function ConfirmIdentity({
    methods,
    email,
    onConfirmed,
}: {
    methods: ConfirmationMethods;
    email: string;
    onConfirmed: () => void;
}) {
    const [usesPassword, setUsesPassword] = useState(methods.password);

    return (
        <div className="flex flex-col gap-4">
            {methods.passkey && (
                <div>
                    <PasskeyVerify
                        routes={{
                            options: passkeyOptions(),
                            submit: passkeyStore(),
                        }}
                        label="Confirm with a passkey"
                        loadingLabel="Confirming..."
                        separator={
                            methods.authenticator
                                ? 'Or use your authenticator app'
                                : 'Or use an emailed code'
                        }
                        onVerified={onConfirmed}
                    />
                </div>
            )}

            {methods.authenticator ? (
                <WithAuthenticator onConfirmed={onConfirmed} />
            ) : usesPassword ? (
                <WithPassword onConfirmed={onConfirmed} />
            ) : (
                <WithEmailedCode email={email} onConfirmed={onConfirmed} />
            )}

            {methods.password && (
                <SwitchMethod onClick={() => setUsesPassword(!usesPassword)}>
                    {usesPassword
                        ? 'Email me a code instead'
                        : 'Use my password instead'}
                </SwitchMethod>
            )}
        </div>
    );
}
