import { Form, usePoll } from '@inertiajs/react';
import {
    ArrowUpCircle,
    Check,
    ChevronRight,
    Copy,
    ExternalLink,
    RefreshCw,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import FormField from '@/components/form-field';
import SoftBadge from '@/components/soft-badge';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Dialog,
    DialogBody,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useClipboard } from '@/hooks/use-clipboard';
import { timeAgo } from '@/lib/format';
import { checkForUpdates } from '@/routes/environment';
import {
    coolify,
    disconnect,
    railway,
    start,
} from '@/routes/environment/update';

export type InstalledWith = 'railway' | 'docker' | 'git';

/** How MomCRM updates itself in one click. */
export type UpdateMethod = 'railway' | 'coolify' | 'git';

/** A token MomCRM was given for a host. The token itself never reaches the page. */
export type UpdateConnection = {
    method: UpdateMethod;
    settings: Record<string, string>;
    connected_at: string | null;
};

/** An update started from this page. */
export type UpdateRun = {
    method: UpdateMethod;
    version: string;
    status: 'running' | 'failed';
    /** The step a git update is on. */
    step: string | null;
    message: string | null;
    /** The end of the failed step's output. */
    output: string | null;
    started_at: string;
    /** Running for over half an hour: the host's deploy may have failed. */
    is_slow: boolean;
};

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
    one_click: {
        railway: UpdateConnection | null;
        coolify: UpdateConnection | null;
        git: { is_available: boolean; unavailable_because: string | null };
    };
    /** Null when none was started, or this copy already is its release. */
    update: UpdateRun | null;
};

const methodLabels: Record<UpdateMethod, string> = {
    railway: 'Railway',
    coolify: 'Coolify',
    git: 'git',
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
                        'docker compose --env-file docker.env up -d --build',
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
                    'npm ci',
                    'npm run build',
                    'php artisan momcrm:install --no-interaction --skip-assets',
                    'php artisan queue:restart',
                ]}
            />
            <p className="text-muted-foreground">
                <code className="font-mono text-xs text-foreground">
                    momcrm:install
                </code>{' '}
                keeps your settings and updates the database, and{' '}
                <code className="font-mono text-xs text-foreground">
                    queue:restart
                </code>{' '}
                has the queue workers pick up the new code.
            </p>
        </div>
    );
}

/**
 * Starts the update with a token MomCRM already has, or with none for a git
 * checkout.
 */
function UpdateNowButton({
    method,
    version,
    onStarted,
}: {
    method: UpdateMethod;
    version: string;
    onStarted: () => void;
}) {
    return (
        <Form {...start.form()} onSuccess={onStarted}>
            {({ processing }) => (
                <>
                    <input type="hidden" name="method" value={method} />
                    <SubmitButton
                        size="sm"
                        icon={ArrowUpCircle}
                        processing={processing}
                    >
                        Update to {version}
                    </SubmitButton>
                </>
            )}
        </Form>
    );
}

function ForgetTokenButton({ method }: { method: 'railway' | 'coolify' }) {
    return (
        <Form {...disconnect.form(method)}>
            {({ processing }) => (
                <Button
                    size="sm"
                    variant="ghost"
                    disabled={processing}
                    className="text-muted-foreground"
                >
                    Forget token
                </Button>
            )}
        </Form>
    );
}

/**
 * Railway: a project token, given once. Railway reaches only the environment
 * the token was made for.
 */
function RailwayOneClick({
    connection,
    version,
    onStarted,
}: {
    connection: UpdateConnection | null;
    version: string;
    onStarted: () => void;
}) {
    if (connection !== null) {
        return (
            <div className="space-y-3 text-sm">
                <p>
                    MomCRM updates the services in the{' '}
                    <span className="font-medium">
                        {connection.settings.project}
                    </span>{' '}
                    project&apos;s {connection.settings.environment} environment
                    that run its image, and Railway deploys them. The database
                    is updated before the new version starts.
                </p>
                <div className="flex flex-wrap items-center gap-2">
                    <UpdateNowButton
                        method="railway"
                        version={version}
                        onStarted={onStarted}
                    />
                    <ForgetTokenButton method="railway" />
                </div>
            </div>
        );
    }

    return (
        <Form
            {...railway.form()}
            onSuccess={onStarted}
            className="space-y-3 text-sm"
        >
            {({ processing, errors }) => (
                <>
                    <p>
                        Give MomCRM a Railway project token once, and it updates
                        itself from then on.
                    </p>
                    <ol className="list-decimal space-y-1 pl-5 text-muted-foreground">
                        <li>
                            In your Railway project, open Settings → Tokens.
                        </li>
                        <li>
                            Create a token for the environment MomCRM runs in,
                            and paste it here.
                        </li>
                    </ol>
                    <input type="hidden" name="update" value="1" />
                    <FormField
                        id="railway-token"
                        label="Project token"
                        hint="Kept encrypted. It reaches only that one environment."
                        error={errors.token}
                    >
                        <Input
                            id="railway-token"
                            name="token"
                            type="password"
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <SubmitButton
                        size="sm"
                        icon={ArrowUpCircle}
                        processing={processing}
                    >
                        Update to {version}
                    </SubmitButton>
                </>
            )}
        </Form>
    );
}

/**
 * Coolify: the application's Deploy Webhook and an API token, given once.
 */
function CoolifyOneClick({
    connection,
    version,
    onStarted,
}: {
    connection: UpdateConnection | null;
    version: string;
    onStarted: () => void;
}) {
    if (connection !== null) {
        return (
            <div className="space-y-3 text-sm">
                <p>
                    MomCRM points the{' '}
                    <span className="font-medium">
                        {connection.settings.name || 'MomCRM'}
                    </span>{' '}
                    application on {connection.settings.url} at {version}, and
                    Coolify deploys it. The database is updated when it starts.
                </p>
                <div className="flex flex-wrap items-center gap-2">
                    <UpdateNowButton
                        method="coolify"
                        version={version}
                        onStarted={onStarted}
                    />
                    <ForgetTokenButton method="coolify" />
                </div>
            </div>
        );
    }

    return (
        <Form
            {...coolify.form()}
            onSuccess={onStarted}
            className="space-y-3 text-sm"
        >
            {({ processing, errors }) => (
                <>
                    <p>
                        On Coolify, give MomCRM an API token once, and it
                        updates itself from then on.
                    </p>
                    <ol className="list-decimal space-y-1 pl-5 text-muted-foreground">
                        <li>
                            In Coolify, turn on Settings → Advanced → API
                            access.
                        </li>
                        <li>
                            Under Keys &amp; Tokens → API tokens, create one
                            with the read, read:sensitive, write, delete and
                            deploy permissions. read:sensitive and delete let it
                            edit its variables too.
                        </li>
                        <li>
                            Copy the Deploy Webhook from MomCRM&apos;s Webhooks
                            tab.
                        </li>
                    </ol>
                    <input type="hidden" name="update" value="1" />
                    <FormField
                        id="coolify-webhook"
                        label="Deploy Webhook"
                        error={errors.webhook_url}
                    >
                        <Input
                            id="coolify-webhook"
                            name="webhook_url"
                            placeholder="https://coolify.example.com/api/v1/deploy?uuid=…"
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <FormField
                        id="coolify-token"
                        label="API token"
                        hint="Kept encrypted, and used only to update MomCRM and edit its variables."
                        error={errors.token}
                    >
                        <Input
                            id="coolify-token"
                            name="token"
                            type="password"
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <SubmitButton
                        size="sm"
                        icon={ArrowUpCircle}
                        processing={processing}
                    >
                        Update to {version}
                    </SubmitButton>
                </>
            )}
        </Form>
    );
}

function GitOneClick({
    git,
    version,
    onStarted,
}: {
    git: ReleaseStatus['one_click']['git'];
    version: string;
    onStarted: () => void;
}) {
    if (!git.is_available) {
        return (
            <p className="text-sm text-muted-foreground">
                {git.unavailable_because} Use the steps below instead.
            </p>
        );
    }

    return (
        <div className="space-y-3 text-sm">
            <p>
                MomCRM checks out v{version} in the folder it runs from,
                installs its packages, builds the front end, updates the
                database and restarts the queue workers. This takes a few
                minutes.
            </p>
            <UpdateNowButton
                method="git"
                version={version}
                onStarted={onStarted}
            />
        </div>
    );
}

/**
 * The steps to type, folded away below the one-click update.
 */
function ByHand({
    isOpen,
    children,
}: {
    isOpen: boolean;
    children: ReactNode;
}) {
    return (
        <Collapsible defaultOpen={isOpen} className="group/by-hand">
            <CollapsibleTrigger className="flex items-center gap-1 text-sm font-medium text-muted-foreground hover:text-foreground">
                <ChevronRight className="size-4 transition-transform group-data-[state=open]/by-hand:rotate-90" />
                Update by hand instead
            </CollapsibleTrigger>
            <CollapsibleContent className="pt-3">{children}</CollapsibleContent>
        </Collapsible>
    );
}

const methodTitles: Record<InstalledWith, string> = {
    railway: 'On Railway',
    docker: 'With Docker or Coolify',
    git: 'From a git checkout',
};

/**
 * How to update, starting with the way this copy seems to be installed: in
 * one click where MomCRM can reach its host (Railway and Coolify once given
 * a token, a git checkout on a live install), with the steps to do it by
 * hand below. Once a host is connected, that is how this copy runs, so only
 * its one-click update is shown. A new major version is updated by hand only.
 */
function UpdateDialog({
    release,
    onClose,
}: {
    release: ReleaseStatus & { latest: string };
    onClose: () => void;
}) {
    const connectedMethods: InstalledWith[] = [
        ...(release.one_click.railway ? (['railway'] as const) : []),
        ...(release.one_click.coolify ? (['docker'] as const) : []),
    ];
    const methods: InstalledWith[] =
        connectedMethods.length > 0
            ? connectedMethods
            : [
                  release.installed_with,
                  ...(['railway', 'docker', 'git'] as const).filter(
                      (method) => method !== release.installed_with,
                  ),
              ];
    const [shown, setShown] = useState<InstalledWith>(
        methods.includes(release.installed_with)
            ? release.installed_with
            : methods[0],
    );
    const isShownConnected = connectedMethods.includes(shown);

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
                    {methods.length > 1 && (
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
                    )}
                    <div
                        role={methods.length > 1 ? 'tabpanel' : undefined}
                        className="space-y-4"
                    >
                        {release.is_major_update ? (
                            <Steps method={shown} version={release.latest} />
                        ) : (
                            <>
                                {shown === 'railway' && (
                                    <RailwayOneClick
                                        connection={release.one_click.railway}
                                        version={release.latest}
                                        onStarted={onClose}
                                    />
                                )}
                                {shown === 'docker' && (
                                    <CoolifyOneClick
                                        connection={release.one_click.coolify}
                                        version={release.latest}
                                        onStarted={onClose}
                                    />
                                )}
                                {shown === 'git' && (
                                    <GitOneClick
                                        git={release.one_click.git}
                                        version={release.latest}
                                        onStarted={onClose}
                                    />
                                )}
                                {!isShownConnected && (
                                    <ByHand
                                        isOpen={
                                            shown === 'git' &&
                                            !release.one_click.git.is_available
                                        }
                                    >
                                        <Steps
                                            method={shown}
                                            version={release.latest}
                                        />
                                    </ByHand>
                                )}
                            </>
                        )}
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
    const update = release.update;

    if (update?.status === 'running') {
        if (update.is_slow) {
            return `Updating to ${update.version} since ${timeAgo(update.started_at)}. Check the deploy on ${methodLabels[update.method]}: this page shows the new version once it runs.`;
        }

        return update.method === 'git'
            ? `Updating to ${update.version}${update.step ? `: ${update.step.toLowerCase()}…` : '…'}`
            : `${methodLabels[update.method]} is deploying ${update.version}. MomCRM restarts in a few minutes.`;
    }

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
 * Why the last update stopped, with the end of what the failed step printed.
 */
function UpdateFailure({ update }: { update: UpdateRun }) {
    return (
        <div className="w-full space-y-2 rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm">
            <p>
                <span className="font-medium">
                    The update to {update.version} stopped.
                </span>{' '}
                {update.message}
            </p>
            {update.output && (
                <Collapsible className="group/output">
                    <CollapsibleTrigger className="flex items-center gap-1 text-xs font-medium text-muted-foreground hover:text-foreground">
                        <ChevronRight className="size-3.5 transition-transform group-data-[state=open]/output:rotate-90" />
                        What it printed
                    </CollapsibleTrigger>
                    <CollapsibleContent className="pt-2">
                        <pre className="max-h-60 overflow-auto rounded-md bg-muted px-3 py-2 font-mono text-xs leading-relaxed whitespace-pre-wrap">
                            {update.output}
                        </pre>
                    </CollapsibleContent>
                </Collapsible>
            )}
        </div>
    );
}

/**
 * While an update runs the page asks every few seconds how it is going. The
 * site restarts on the new version part way through, so a failed request
 * then is expected and not shown. Once this copy is the new release, it
 * says so.
 */
function useFollowUpdate(release: ReleaseStatus) {
    const isRunning = release.update?.status === 'running';
    const following = useRef<string | null>(null);
    const { start: startPolling, stop: stopPolling } = usePoll(
        5000,
        {
            only: ['release'],
            onHttpException: () => false,
            onNetworkError: () => false,
        },
        { autoStart: false },
    );

    useEffect(() => {
        if (isRunning) {
            following.current = release.update?.version ?? null;
            startPolling();
        } else {
            stopPolling();
        }
    }, [isRunning, release.update?.version, startPolling, stopPolling]);

    useEffect(() => {
        if (
            following.current !== null &&
            release.update === null &&
            release.installed === following.current
        ) {
            toast.success(`MomCRM ${release.installed} is installed.`);
            following.current = null;
        }
    }, [release.update, release.installed]);
}

/**
 * Which MomCRM release this is, whether a newer one is out (GitHub is asked
 * once a day), and how to update: in one click where it can.
 */
export default function ReleaseStatusCard({
    release,
}: {
    release: ReleaseStatus;
}) {
    const [updating, setUpdating] = useState(false);
    const latest = release.latest;
    const update = release.update;
    const isRunning = update?.status === 'running';

    useFollowUpdate(release);

    return (
        <section
            aria-label="MomCRM version"
            className="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-card px-4 py-3 shadow-xs"
        >
            <div className="min-w-0 space-y-0.5">
                <p className="flex items-center gap-2 text-sm font-medium">
                    MomCRM {release.installed ?? '(version unknown)'}
                    {isRunning ? (
                        <SoftBadge tone="info">
                            <Spinner className="size-3" />
                            Updating
                        </SoftBadge>
                    ) : (
                        release.is_update_available && (
                            <SoftBadge tone="warning">
                                {release.is_major_update
                                    ? 'Major update'
                                    : 'Update available'}
                            </SoftBadge>
                        )
                    )}
                </p>
                <p className="text-xs text-muted-foreground">
                    {statusLine(release)}
                </p>
            </div>
            <div className="flex shrink-0 gap-2">
                {release.checks_enabled && !isRunning && (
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
                {release.is_update_available &&
                    latest !== null &&
                    (!isRunning || update.is_slow) && (
                        <Button size="sm" onClick={() => setUpdating(true)}>
                            <ArrowUpCircle />
                            {update?.status === 'failed'
                                ? 'Try again'
                                : 'Update'}
                        </Button>
                    )}
            </div>

            {update?.status === 'failed' && <UpdateFailure update={update} />}

            {updating && latest !== null && (
                <UpdateDialog
                    release={{ ...release, latest }}
                    onClose={() => setUpdating(false)}
                />
            )}
        </section>
    );
}
