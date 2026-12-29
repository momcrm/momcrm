import { Form, Head, usePage } from '@inertiajs/react';
import { Info } from 'lucide-react';
import SocialButtons from '@/components/auth/social-buttons';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import TextLink from '@/components/text-link';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import SendEmailCodeController from '@/actions/App/Auth/Controllers/SendEmailCodeController';
import { login, signup } from '@/routes';
import type { Option } from '@/types';

type Props = {
    mode: 'sign_up' | 'log_in';
    email: string | null;
    status?: string;
    /** Why the address just proven may not make an account here. */
    signUpRefused?: string | null;
    socialProviders: Option[];
};

/**
 * One email field for both signing up and logging in, as in Notion. We email a
 * code either way, so the page never says whether an account exists. On an
 * invite-only MomCRM it asks for the address an invitation was sent to and
 * stops offering sign-up to anyone else. For a team's customers it carries the
 * team's name, and leaves out what only staff use.
 */
export default function Continue({
    mode,
    email,
    status,
    signUpRefused,
    socialProviders,
}: Props) {
    const { canSignUp = false, signInBrand } = usePage().props;
    const isSignUp = mode === 'sign_up';

    return (
        <>
            <Head title={isSignUp ? 'Sign up' : 'Log in'} />

            {/* The heading lives here, not in layout props, so it can't linger on the next page. */}
            <div className="-mt-3 text-center">
                <h1 className="text-lg leading-snug font-semibold">
                    {signInBrand
                        ? `Sign in to ${signInBrand.name}`
                        : isSignUp
                          ? 'MomCRM: every client, every ticket.'
                          : 'Log in to MomCRM'}
                </h1>
                <p className="text-base text-muted-foreground">
                    {signInBrand
                        ? 'Your company portal'
                        : !isSignUp
                          ? 'Welcome back'
                          : canSignUp
                            ? 'Sign up with your work email'
                            : 'Sign up with the email your invitation was sent to'}
                </p>
            </div>

            {signUpRefused && (
                <Alert data-test="sign-up-refused">
                    <Info />
                    <AlertDescription>{signUpRefused}</AlertDescription>
                </Alert>
            )}

            {status && (
                <p className="text-center text-sm font-medium text-green-600">
                    {status}
                </p>
            )}

            {!isSignUp && !signInBrand && (
                <PasskeyVerify separator="Or continue with your email" />
            )}

            <Form
                {...SendEmailCodeController.form()}
                disableWhileProcessing
                className="flex flex-col gap-4"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="email" className="text-xs">
                                Work email
                            </Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                defaultValue={email ?? ''}
                                required
                                autoFocus
                                autoComplete="email"
                                placeholder="name@company.com"
                            />
                            <InputError message={errors.email} />
                        </div>

                        {isSignUp && canSignUp && (
                            <p className="rounded-md bg-muted px-3 py-2 text-sm">
                                <strong>Tip:</strong> Use your work email so
                                it's easier for your team to join you on MomCRM.
                            </p>
                        )}

                        <Button
                            type="submit"
                            className="w-full"
                            data-test="continue-with-email-button"
                        >
                            {processing && <Spinner />}
                            Continue
                        </Button>
                    </>
                )}
            </Form>

            <SocialButtons providers={socialProviders} />

            <p className="text-center text-sm text-muted-foreground">
                {signInBrand ? (
                    <>
                        Work at {signInBrand.name}?{' '}
                        <TextLink href={login()}>Log in to MomCRM</TextLink>
                    </>
                ) : isSignUp ? (
                    <>
                        Existing user?{' '}
                        <TextLink href={login()}>Log in</TextLink>
                    </>
                ) : canSignUp ? (
                    <>
                        New to MomCRM?{' '}
                        <TextLink href={signup()}>Sign up</TextLink>
                    </>
                ) : (
                    <>New to MomCRM? Ask your team's owner for an invitation.</>
                )}
            </p>

            <p className="text-center text-xs text-muted-foreground">
                By continuing, you agree to MomCRM's terms and acknowledge its
                privacy policy.
            </p>
        </>
    );
}
