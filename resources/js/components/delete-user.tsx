import { SettingsSection } from '@/components/settings-section';
import { Form } from '@inertiajs/react';
import { useRef, useState } from 'react';
import CodeInput from '@/components/auth/code-input';
import SendConfirmationCodeController from '@/actions/App/Auth/Controllers/SendConfirmationCodeController';
import DeleteProfileController from '@/actions/App/User/Controllers/DeleteProfileController';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

function SendCodeButton() {
    return (
        <Form
            {...SendConfirmationCodeController.form()}
            options={{ preserveScroll: true }}
        >
            {({ processing }) => (
                <Button
                    type="submit"
                    variant="outline"
                    size="sm"
                    disabled={processing}
                >
                    Email me a code
                </Button>
            )}
        </Form>
    );
}

export default function DeleteUser({
    hasPassword = true,
}: {
    hasPassword?: boolean;
}) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const [code, setCode] = useState('');

    return (
        <SettingsSection
            tone="destructive"
            title="Delete account"
            description="Delete your account and all of its resources"
        >
            <div className="flex flex-wrap items-center justify-between gap-4 px-4 py-3.5">
                <p className="text-sm text-muted-foreground">
                    Please proceed with caution, this cannot be undone.
                </p>
                <Dialog>
                    <DialogTrigger asChild>
                        <Button
                            variant="destructive"
                            data-test="delete-user-button"
                        >
                            Delete account
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>
                            Are you sure you want to delete your account?
                        </DialogTitle>
                        <DialogDescription>
                            Once your account is deleted, all of its resources
                            and data will also be permanently deleted.{' '}
                            {hasPassword
                                ? 'Enter your password to confirm.'
                                : "We'll email you a code to confirm it's you."}
                        </DialogDescription>

                        {!hasPassword && <SendCodeButton />}

                        <Form
                            {...DeleteProfileController.form()}
                            options={{
                                preserveScroll: true,
                            }}
                            onError={() => passwordInput.current?.focus()}
                            resetOnSuccess
                            className="space-y-6"
                        >
                            {({ resetAndClearErrors, processing, errors }) => (
                                <>
                                    <DialogBody>
                                        {hasPassword ? (
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor="password"
                                                    className="sr-only"
                                                >
                                                    Password
                                                </Label>

                                                <PasswordInput
                                                    id="password"
                                                    name="password"
                                                    ref={passwordInput}
                                                    placeholder="Password"
                                                    autoComplete="current-password"
                                                />

                                                <InputError
                                                    message={errors.password}
                                                />
                                            </div>
                                        ) : (
                                            <div className="grid gap-2">
                                                <CodeInput
                                                    value={code}
                                                    onChange={setCode}
                                                />
                                                <InputError
                                                    className="text-center"
                                                    message={errors.code}
                                                />
                                            </div>
                                        )}
                                    </DialogBody>

                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                variant="secondary"
                                                onClick={() =>
                                                    resetAndClearErrors()
                                                }
                                            >
                                                Cancel
                                            </Button>
                                        </DialogClose>

                                        <Button
                                            variant="destructive"
                                            disabled={processing}
                                            asChild
                                        >
                                            <button
                                                type="submit"
                                                data-test="confirm-delete-user-button"
                                            >
                                                Delete account
                                            </button>
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </SettingsSection>
    );
}
