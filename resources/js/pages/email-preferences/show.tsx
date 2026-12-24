import { Form, Head } from '@inertiajs/react';
import { MailCheck, MailX } from 'lucide-react';
import UpdateEmailPreferencesController from '@/actions/App/EmailPreference/Controllers/UpdateEmailPreferencesController';
import { SubmitButton } from '@/components/submit-button';

/**
 * Where someone says whether they want a team's marketing emails, reached
 * from their own link. It has no app around it, only the team's name.
 * Opening it changes nothing: they unsubscribe, or subscribe again, with
 * the button.
 */
export default function EmailPreferences({
    teamName,
    email,
    status,
    token,
}: {
    teamName: string;
    email: string;
    /** Null while they have said nothing either way. */
    status: 'subscribed' | 'unsubscribed' | null;
    token: string;
}) {
    const isUnsubscribed = status === 'unsubscribed';

    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-muted/40 px-4 py-10">
            <Head title={`Emails from ${teamName}`}>
                <meta name="robots" content="noindex" />
            </Head>

            <main className="w-full max-w-md rounded-xl border bg-card p-6 shadow-sm sm:p-8">
                <p className="text-sm font-medium text-muted-foreground">
                    {teamName}
                </p>

                <h1 className="mt-1 text-xl font-semibold">
                    {isUnsubscribed
                        ? 'You are unsubscribed'
                        : 'Email preferences'}
                </h1>
                <p className="mt-2 text-sm text-muted-foreground">
                    {isUnsubscribed ? (
                        <>
                            {teamName} will not send marketing emails to{' '}
                            <span className="font-medium text-foreground">
                                {email}
                            </span>
                            . You may still get emails about work they do for
                            you, such as replies and invoices.
                        </>
                    ) : (
                        <>
                            {status === 'subscribed'
                                ? 'You are subscribed to marketing emails from '
                                : 'Stop marketing emails from '}
                            {teamName} to{' '}
                            <span className="font-medium text-foreground">
                                {email}
                            </span>
                            {status === 'subscribed'
                                ? '. You can unsubscribe at any time.'
                                : ' here. You will still get emails about work they do for you, such as replies and invoices.'}
                        </>
                    )}
                </p>

                <Form
                    {...UpdateEmailPreferencesController.form(token)}
                    options={{ preserveScroll: true }}
                    className="mt-6"
                >
                    {({ processing }) => (
                        <>
                            <input
                                type="hidden"
                                name="status"
                                value={
                                    isUnsubscribed
                                        ? 'subscribed'
                                        : 'unsubscribed'
                                }
                            />
                            <SubmitButton
                                icon={isUnsubscribed ? MailCheck : MailX}
                                processing={processing}
                                variant={isUnsubscribed ? 'outline' : 'default'}
                                className="w-full"
                                data-test="update-email-preferences-button"
                            >
                                {isUnsubscribed
                                    ? 'Subscribe again'
                                    : 'Unsubscribe'}
                            </SubmitButton>
                        </>
                    )}
                </Form>
            </main>

            <p className="mt-6 text-xs text-subtle-foreground">
                Powered by MomCRM
            </p>
        </div>
    );
}
