import { Form } from '@inertiajs/react';
import { useState } from 'react';
import CancelEmailChangeController from '@/actions/App/User/Controllers/CancelEmailChangeController';
import ConfirmEmailChangeController from '@/actions/App/User/Controllers/ConfirmEmailChangeController';
import ResendEmailChangeCodeController from '@/actions/App/User/Controllers/ResendEmailChangeCodeController';
import CodeInput, { CODE_LENGTH } from '@/components/auth/code-input';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

/**
 * Asks for the code sent to the address someone wants to change their email
 * to. Their email stays what it was until the code is right.
 */
export default function ConfirmEmailChange({
    pendingEmail,
}: {
    pendingEmail: string;
}) {
    const [code, setCode] = useState('');

    return (
        <div
            className="space-y-4 rounded-xl border bg-card p-4 shadow-xs"
            data-test="confirm-email-change"
        >
            <div className="space-y-0.5">
                <p className="text-sm font-medium">
                    Confirm your new email address
                </p>
                <p className="text-sm text-muted-foreground">
                    We emailed a code to{' '}
                    <span className="font-medium text-foreground">
                        {pendingEmail}
                    </span>
                    . Enter it to make that your email address. Until then, your
                    email stays as it is.
                </p>
            </div>

            <Form
                {...ConfirmEmailChangeController.form()}
                options={{ preserveScroll: true }}
                onError={() => setCode('')}
                className="flex flex-col items-start gap-3"
            >
                {({ processing, errors }) => (
                    <>
                        <CodeInput value={code} onChange={setCode} />
                        <InputError message={errors.code} />
                        <Button
                            disabled={processing || code.length < CODE_LENGTH}
                            data-test="confirm-email-change-button"
                        >
                            {processing && <Spinner />}
                            Confirm new email
                        </Button>
                    </>
                )}
            </Form>

            <div className="flex flex-wrap gap-2">
                <Form
                    {...ResendEmailChangeCodeController.form()}
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            variant="outline"
                            size="sm"
                            disabled={processing}
                        >
                            Send a new code
                        </Button>
                    )}
                </Form>
                <Form
                    {...CancelEmailChangeController.form()}
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            variant="ghost"
                            size="sm"
                            disabled={processing}
                        >
                            Keep my current email
                        </Button>
                    )}
                </Form>
            </div>
        </div>
    );
}
