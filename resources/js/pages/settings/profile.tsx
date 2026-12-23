import {
    SettingsFooter,
    SettingsHeader,
    SettingsRow,
    SettingsSection,
} from '@/components/settings-section';
import { Check, UserRound } from 'lucide-react';
import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import UpdateProfileController from '@/actions/App/User/Controllers/UpdateProfileController';
import ConfirmEmailChange from '@/components/confirm-email-change';
import { SubmitButton } from '@/components/submit-button';
import DeleteUser from '@/components/delete-user';
import { Input } from '@/components/ui/input';
import NativeSelect from '@/components/native-select';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

/** Every timezone the browser knows, e.g. "Australia/Perth". */
const timezones: string[] = Intl.supportedValuesOf('timeZone');
const browserTimezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

export default function Profile({
    mustVerifyEmail,
    hasPassword,
    requestedEmail,
    status,
}: {
    mustVerifyEmail: boolean;
    hasPassword: boolean;
    /** The address they typed before being sent to confirm it's them. */
    requestedEmail?: string | null;
    status?: string;
}) {
    const { auth } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Profile settings" />

            <SettingsHeader
                icon={UserRound}
                title="Profile"
                description="Update your name, email address and what teammates see on your member page"
            />
            <SettingsSection
                title="Your details"
                description="Teammates see your name, job title and timezone."
            >
                <Form
                    {...UpdateProfileController.form()}
                    options={{ preserveScroll: true }}
                    className="divide-y"
                >
                    {({ processing, errors }) => (
                        <>
                            <SettingsRow
                                label="First name"
                                htmlFor="first_name"
                                error={errors.first_name}
                            >
                                <Input
                                    id="first_name"
                                    defaultValue={auth.user.first_name ?? ''}
                                    name="first_name"
                                    required
                                    maxLength={100}
                                    autoComplete="given-name"
                                    placeholder="First name"
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Last name"
                                htmlFor="last_name"
                                error={errors.last_name}
                            >
                                <Input
                                    id="last_name"
                                    defaultValue={auth.user.last_name ?? ''}
                                    name="last_name"
                                    required
                                    maxLength={100}
                                    autoComplete="family-name"
                                    placeholder="Last name"
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Email address"
                                htmlFor="email"
                                description={
                                    requestedEmail
                                        ? 'Save to send a code to this address.'
                                        : "To change it, we'll ask you to confirm it's you, then email a code to the new address."
                                }
                                error={errors.email}
                            >
                                <Input
                                    id="email"
                                    type="email"
                                    defaultValue={
                                        requestedEmail ?? auth.user.email
                                    }
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Email address"
                                />
                                {mustVerifyEmail &&
                                    auth.user.email_verified_at === null && (
                                        <div className="mt-2">
                                            <p className="text-sm text-muted-foreground">
                                                Your email address is
                                                unverified.{' '}
                                                <Link
                                                    href={send()}
                                                    as="button"
                                                    className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                                >
                                                    Click here to re-send the
                                                    verification email.
                                                </Link>
                                            </p>

                                            {status ===
                                                'verification-link-sent' && (
                                                <div className="mt-2 text-sm font-medium text-success">
                                                    A new verification link has
                                                    been sent to your email
                                                    address.
                                                </div>
                                            )}
                                        </div>
                                    )}
                            </SettingsRow>
                            <SettingsRow
                                label="Job title"
                                htmlFor="job_title"
                                error={errors.job_title}
                            >
                                <Input
                                    id="job_title"
                                    defaultValue={auth.user.job_title ?? ''}
                                    name="job_title"
                                    maxLength={100}
                                    autoComplete="organization-title"
                                    placeholder="e.g. Head of Support"
                                />
                            </SettingsRow>
                            <SettingsRow
                                label="Timezone"
                                htmlFor="timezone"
                                error={errors.timezone}
                            >
                                <NativeSelect
                                    id="timezone"
                                    name="timezone"
                                    defaultValue={auth.user.timezone ?? ''}
                                >
                                    <option value="">Not set</option>
                                    {timezones.map((timezone) => (
                                        <option key={timezone} value={timezone}>
                                            {timezone.replaceAll('_', ' ')}
                                            {timezone === browserTimezone
                                                ? ' (this device)'
                                                : ''}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </SettingsRow>
                            <SettingsFooter>
                                <SubmitButton
                                    icon={Check}
                                    processing={processing}
                                    data-test="update-profile-button"
                                >
                                    Save
                                </SubmitButton>
                            </SettingsFooter>
                        </>
                    )}
                </Form>
            </SettingsSection>
            {typeof auth.user.pending_email === 'string' && (
                <ConfirmEmailChange pendingEmail={auth.user.pending_email} />
            )}

            <DeleteUser hasPassword={hasPassword} />
        </>
    );
}

Profile.layout = {
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
