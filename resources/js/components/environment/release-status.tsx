import { Form } from '@inertiajs/react';
import {
    ArrowUpCircle,
    Check,
    Copy,
    ExternalLink,
    RefreshCw,
} from 'lucide-react';
import { useState } from 'react';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { useClipboard } from '@/hooks/use-clipboard';
import { timeAgo } from '@/lib/format';
import { checkForUpdates } from '@/routes/environment';

export type InstalledWith = 'railway' | 'docker' | 'git';

export type ReleaseStatus = {
    /** This copy's release, from CHANGELOG.md. Null when it names none. */
    installed: string | null;
    /** The newest release on GitHub at the last check. */
    latest: string | null;
    latest_url: string | null;
    releases_url: string;
    checked_at: string | null;
    /** Off with MOMCRM_CHECK_FOR_UPDATES=false. */
    checks_enabled: boolean;
    is_update_available: boolean;
    /** A new major version comes with steps to do by hand. */
    is_major_update: boolean;
    /** Which update steps to show first. */
    installed_with: InstalledWith;
};

function ExternalTextLink({
    href,
    children,
}: {
    href: string;
    children: React.ReactNode;
}) {
    return (
        <a
            href={href}
            target="_blank"
            rel="noreferrer"
            className="inline-flex items-center gap-1 font-medium text-foreground underline-offset-4 hover:underline"
        >
            {children}
            <ExternalLink className="size-3" />
        </a>
    );
}

/**
 * Commands to run, one per line, with a button that copies them all.
 */
function Commands({ lines }: { lines: string[] }) {
    const [copied, copy] = useClipboard();
    const text = lines.join('\n');

    return (
        <div className="relative">
            <pre className="overflow-x-auto rounded-md bg-muted px-3 py-2 pr-10 font-mono text-xs leading-relaxed">
                {text}
            </pre>
            <Button
                variant="ghost"
                size="icon-xs"
                className="absolute top-1.5 right-1.5"
                aria-label="Copy commands"
                onClick={() => void copy(text)}
            >
                {copied === text ? <Check /> : <Copy />}
            </Button>
        </div>
    );
}

function Steps({
    method,
    version,
}: {
    method: InstalledWith;
    version: string;
}) {
    const image = `ghcr.io/momcrm/momcrm:${version}`;

    if (method === 'railway') {
        return (
            <ol className="list-decimal space-y-1.5 pl-5 text-sm">
                <li>
                    In your Railway project, open the MomCRM, Worker and
                    Scheduler services in turn.
                </li>
                <li>
                    In each one&apos;s Settings → Source, change the image to{' '}
                    <code className="font-mono text-xs">{image}</code>, then
                    deploy. The database is updated before the new version
                    starts.
                </li>
                <li className="text-muted-foreground">
                    To get new releases without doing this, choose{' '}
                    <span className="text-foreground">
                        Configure Auto Updates
                    </span>{' '}
                    there, with minor updates and patches.
                </li>
            </ol>
        );
    }

    if (method === 'docker') {
        return (
            <div className="space-y-3 text-sm">
                <p>
                    On Coolify, redeploy the resource. With Docker Compose, in
                    the folder you cloned:
                </p>
                <Commands
                    lines={[
                        'git fetch --tags',
                        `git checkout v${version}`,
                        'docker compose up -d --build',
                    ]}
                />
                <p className="text-muted-foreground">
                    Running the image on its own? Start{' '}
                    <code className="font-mono text-xs text-foreground">
                        {image}
                    </code>{' '}
                    in place of the old one. The database is updated when it
                    starts.
                </p>
            </div>
        );
    }

    return (
        <div className="space-y-3 text-sm">
            <p>In the folder MomCRM runs from:</p>
            <Commands
                lines={[
                    'git fetch --tags',
                    `git checkout v${version}`,
                    'composer install --no-dev',
                    'php artisan momcrm:install',
                ]}
            />
            <p className="text-muted-foreground">
                <code className="font-mono text-xs text-foreground">
                    momcrm:install
                </code>{' '}
                keeps your settings, updates the database and rebuilds the front
                end. Then restart the queue workers.
            </p>
        </div>
    );
}

const methodTitles: Record<InstalledWith, string> = {
    railway: 'On Railway',
    docker: 'With Docker or Coolify',
    git: 'From a git checkout',
};

/**
 * How to update, starting with the way this copy seems to be installed. It
 * can't update itself: that would need the host's keys or the Docker socket.
 */
function UpdateDialog({
    release,
    onClose,
}: {
    release: ReleaseStatus & { latest: string };
    onClose: () => void;
}) {
    const methods: InstalledWith[] = [
        release.installed_with,
        ...(['railway', 'docker', 'git'] as const).filter(
            (method) => method !== release.installed_with,
        ),
    ];
    const [shown, setShown] = useState<InstalledWith>(release.installed_with);

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogTitle>Update to MomCRM {release.latest}</DialogTitle>
                <DialogDescription>
                    {release.installed ? `This is ${release.installed}. ` : ''}
                    Read what changed before you update.
                </DialogDescription>
                <DialogBody className="space-y-4">
                    {release.is_major_update && (
                        <p className="rounded-md border border-warning/30 bg-warning/10 px-3 py-2 text-sm">
                            {release.latest} is a new major version. Its
                            changelog lists steps to do by hand, before or after
                            updating.
                        </p>
                    )}
                    {release.latest_url && (
                        <p className="text-sm">
                            <ExternalTextLink href={release.latest_url}>
                                What&apos;s new in {release.latest}
                            </ExternalTextLink>
                        </p>
                    )}
                    <div
                        role="tablist"
                        aria-label="How MomCRM is installed"
                        className="flex flex-wrap gap-1"
                    >
                        {methods.map((method) => (
                            <Button
                                key={method}
                                role="tab"
                                aria-selected={shown === method}
                                size="sm"
                                variant={
                                    shown === method ? 'secondary' : 'ghost'
                                }
                                onClick={() => setShown(method)}
                            >
                                {methodTitles[method]}
                                {method === release.installed_with && (
                                    <span className="text-xs text-muted-foreground">
                                        · this copy
                                    </span>
                                )}
                            </Button>
                        ))}
                    </div>
                    <div role="tabpanel">
                        <Steps method={shown} version={release.latest} />
                    </div>
                </DialogBody>
                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="secondary">Close</Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function statusLine(release: ReleaseStatus): React.ReactNode {
    const checked = release.checked_at
        ? ` · checked ${timeAgo(release.checked_at)}`
        : '';

    if (!release.checks_enabled) {
        return (
            <>
                Update checks are off (MOMCRM_CHECK_FOR_UPDATES).{' '}
                <ExternalTextLink href={release.releases_url}>
                    See releases
                </ExternalTextLink>
            </>
        );
    }

    if (release.latest === null) {
        return 'Not checked for updates yet.';
    }

    if (release.installed === null) {
        return `Latest release ${release.latest}${checked}. CHANGELOG.md doesn't say which release this is.`;
    }

    if (release.is_update_available) {
        return `${release.latest} is available${checked}.`;
    }

    return `Up to date${checked}.`;
}

/**
 * Which MomCRM release this is, whether a newer one is out (GitHub is asked
 * once a day), and how to update.
 */
export default function ReleaseStatusCard({
    release,
}: {
    release: ReleaseStatus;
}) {
    const [updating, setUpdating] = useState(false);
    const latest = release.latest;

    return (
        <section
            aria-label="MomCRM version"
            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card px-4 py-3 shadow-xs"
        >
            <div className="min-w-0 space-y-0.5">
                <p className="flex items-center gap-2 text-sm font-medium">
                    MomCRM {release.installed ?? '(version unknown)'}
                    {release.is_update_available && (
                        <SoftBadge tone="warning">
                            {release.is_major_update
                                ? 'Major update'
                                : 'Update available'}
                        </SoftBadge>
                    )}
                </p>
                <p className="text-xs text-muted-foreground">
                    {statusLine(release)}
                </p>
            </div>
            <div className="flex shrink-0 gap-2">
                {release.checks_enabled && (
                    <Form {...checkForUpdates.form()}>
                        {({ processing }) => (
                            <Button
                                size="sm"
                                variant="outline"
                                disabled={processing}
                            >
                                <RefreshCw
                                    className={
                                        processing ? 'animate-spin' : undefined
                                    }
                                />
                                Check now
                            </Button>
                        )}
                    </Form>
                )}
                {release.is_update_available && latest !== null && (
                    <Button size="sm" onClick={() => setUpdating(true)}>
                        <ArrowUpCircle />
                        Update
                    </Button>
                )}
            </div>

            {updating && latest !== null && (
                <UpdateDialog
                    release={{ ...release, latest }}
                    onClose={() => setUpdating(false)}
                />
            )}
        </section>
    );
}
