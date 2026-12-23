import {
    SettingsFooter,
    SettingsHeader,
    SettingsRow,
    SettingsSection,
} from '@/components/settings-section';
import { Check, Shield } from 'lucide-react';
import { Form, Head } from '@inertiajs/react';
import { useRef } from 'react';
import UpdatePasswordController from '@/actions/App/User/Controllers/UpdatePasswordController';
import { SubmitButton } from '@/components/submit-button';
import PasswordInput from '@/components/password-input';
import { edit } from '@/routes/security';
import type { Props as ManagePasskeysProps } from '@/components/manage-passkeys';
import ManagePasskeys from '@/components/manage-passkeys';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import ManageTwoFactor from '@/components/manage-two-factor';

// oxfmt-ignore
type Props = {
    passwordRules: string;
    hasPassword: boolean;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

export default function Security(props: Props) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <>
            <Head title="Security settings" />

            <SettingsHeader
                icon={Shield}
                title="Security"
                description="How you sign in, and what keeps your account yours."
            />
            <SettingsSection
                title={props.hasPassword ? 'Update password' : 'Set a password'}
                description={
                    props.hasPassword
                        ? "Use a long passphrase you don't use anywhere else."
                        : "You sign in with emailed codes. Add a password if you'd rather type one."
                }
            >
                <Form
                    {...UpdatePasswordController.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    resetOnError={[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]}
                    resetOnSuccess
                    onError={(errors) => {
                        if (errors.password) {
                            passwordInput.current?.focus();
                        }

                        if (errors.current_password) {
                            currentPasswordInput.current?.focus();
                        }
                    }}
                    className="divide-y"
                >
                    {({ errors, processing }) => (
                        <>
                            {props.hasPassword && (
                                <SettingsRow
                                    label="Current password"
                                    htmlFor="current_password"
                                    error={errors.current_password}
                                >
                                    <PasswordInput
                                        id="current_password"
                                        ref={currentPasswordInput}
                                        name="current_password"
                                        autoComplete="current-password"
                                        placeholder="Current password"
                                    />
                                </SettingsRow>
                            )}

                            <SettingsRow
                                label="New password"
                                htmlFor="password"
                                error={errors.password}
                            >
                                <PasswordInput
                                    id="password"
                                    ref={passwordInput}
                                    name="password"
                                    autoComplete="new-password"
                                    placeholder="New password"
                                    passwordrules={props.passwordRules}
                                />
                            </SettingsRow>

                            <SettingsRow
                                label="Confirm password"
                                htmlFor="password_confirmation"
                                error={errors.password_confirmation}
                            >
                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    placeholder="Confirm password"
                                    passwordrules={props.passwordRules}
                                />
                            </SettingsRow>

                            <SettingsFooter>
                                <SubmitButton
                                    icon={Check}
                                    processing={processing}
                                    data-test="update-password-button"
                                >
                                    Save
                                </SubmitButton>
                            </SettingsFooter>
                        </>
                    )}
                </Form>
            </SettingsSection>

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />

            <ManagePasskeys
                canManagePasskeys={props.canManagePasskeys}
                passkeys={props.passkeys}
            />
        </>
    );
}

Security.layout = {
    breadcrumbs: [
        {
            title: 'Security settings',
            href: edit(),
        },
    ],
};
