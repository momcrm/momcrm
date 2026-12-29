import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, home } from '@/routes';

const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: "You don't have access to this",
        description:
            "Your team's access rules don't let you open this page. Ask an owner or admin if you think you should.",
    },
    404: {
        title: "We couldn't find that page",
        description:
            'It may have been moved or deleted, or it belongs to a team you are not in.',
    },
    500: {
        title: 'Something went wrong',
        description:
            'We hit a problem on our side and have been told about it. Try again in a moment.',
    },
    503: {
        title: 'Back soon',
        description:
            "We're doing some maintenance. Please check back in a few minutes.",
    },
};

/**
 * What a customer's contact is told instead, where the words above are about
 * being in a team.
 */
const portalDescriptions: Record<number, string> = {
    403: 'Your access to the portal does not include this page. Ask us if you think it should.',
    404: 'It may have been moved or deleted, or your access to the portal does not include it.',
};

/**
 * The page shown for not-found, forbidden and server errors: inside the app
 * when someone is signed in, inside the portal for a customer's contact, and
 * on its own otherwise.
 */
export default function ErrorPage({ status }: { status: number }) {
    const { auth, portal } = usePage().props;
    const isSignedIn = Boolean(auth?.user);
    const isFramed = isSignedIn || Boolean(portal);
    const { title, description } = messages[status] ?? messages[500];

    return (
        <>
            <Head title={title} />

            <main
                className={
                    isFramed
                        ? 'flex flex-1 items-center justify-center px-4 py-16'
                        : 'flex min-h-svh items-center justify-center bg-background px-4 py-16'
                }
            >
                <div className="flex max-w-md flex-col items-center text-center">
                    {!isFramed && (
                        <Link href={home()} aria-label="Home" className="mb-10">
                            <AppLogoIcon className="size-9 fill-current text-foreground" />
                        </Link>
                    )}
                    <p className="font-mono text-sm font-medium text-subtle-foreground">
                        Error {status}
                    </p>
                    <h1 className="mt-2 text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="mt-3 text-sm text-balance text-muted-foreground">
                        {(portal && portalDescriptions[status]) ?? description}
                    </p>
                    <div className="mt-8 flex items-center gap-2">
                        <Button
                            variant="outline"
                            onClick={() => window.history.back()}
                        >
                            <ArrowLeft />
                            Go back
                        </Button>
                        <Button asChild>
                            <Link href={isSignedIn ? dashboard() : home()}>
                                {isSignedIn ? 'Go to dashboard' : 'Go home'}
                            </Link>
                        </Button>
                    </div>
                </div>
            </main>
        </>
    );
}
