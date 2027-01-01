import { SettingsHeader } from '@/components/settings-section';
import { Form, Head, useHttp } from '@inertiajs/react';
import {
    Eye,
    EyeOff,
    FileCog,
    Lock,
    Pencil,
    Plus,
    RotateCw,
    Search,
    Trash2,
    Check,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import { toast } from 'sonner';
import { useConfirmIdentity } from '@/components/auth/confirm-identity-dialog';
import ConnectHost from '@/components/environment/connect-host';
import ReleaseStatusCard from '@/components/environment/release-status';
import type { ReleaseStatus } from '@/components/environment/release-status';
import { SubmitButton } from '@/components/submit-button';
import FormField from '@/components/form-field';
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
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { isTooManyRequests } from '@/lib/http-errors';
import { timeAgo } from '@/lib/format';
import { apply } from '@/routes/environment';
import { destroy, reveal, store, update } from '@/routes/environment/variables';

type EnvironmentVariable = {
    key: string;
    /** Null for a secret or locked variable: reveal it to read it. */
    value: string | null;
    is_secret: boolean;
    /** `APP_KEY`: never shown, revealed, changed or removed. */
    is_locked: boolean;
    is_empty: boolean;
};

type EnvironmentMeta = {
    /** Deploys cache the config, and then nothing reads the file until it is applied. */
    config_cached: boolean;
    modified_at: string | null;
    changed_at: string | null;
    applied_at: string | null;
    /** A change made on this page has not been applied. Edits over SSH aren't tracked. */
    has_pending_changes: boolean;
};

/** Where the variables live: the `.env`, or the host MomCRM is connected to. */
type EnvironmentSource = {
    kind: 'file' | 'coolify' | 'railway';
    /** `.env`, or the Coolify application's or Railway project's name. */
    name: string;
    /** Why the host's variables couldn't be read. */
    error: string | null;
    file_exists: boolean;
    /** The host to offer connecting when there is no `.env`. */
    connectable: 'coolify' | 'railway';
};

const hostLabels = { coolify: 'Coolify', railway: 'Railway' } as const;

const keyPattern = /^[A-Z][A-Z0-9_]*$/;

/** Where a change is saved, as the dialogs say it. */
function savedTo(source: EnvironmentSource) {
    return source.kind === 'file' ? (
        <>
            the <code className="font-mono">.env</code>, which is backed up
            first
        </>
    ) : (
        hostLabels[source.kind]
    );
}

const referenceHints = {
    file: '${OTHER_KEY} refers to another variable.',
    coolify: '{{ project.KEY }} refers to a shared variable.',
    railway: '${{Service.KEY}} refers to another service’s variable.',
} as const;

/**
 * Reads one value, secrets included, once whoever asks confirmed it's them.
 * The value stays in the component that asked and never reaches the page's
 * props.
 */
function useReveal() {
    const http = useHttp<Record<string, never>, { value: string }>();
    const confirmIdentity = useConfirmIdentity();

    return async (key: string): Promise<string | null> => {
        if (!(await confirmIdentity())) {
            return null;
        }

        return http
            .post(reveal.url(key))
            .then((response) => response.value)
            .catch((error: unknown) => {
                toast.error(
                    isTooManyRequests(error)
                        ? "You've revealed a lot of values. Wait a while, then try again."
                        : `Couldn't reveal ${key}.`,
                );

                return null;
            });
    };
}

/**
 * A variable's value. A secret shows as dots until revealed; the revealed
 * value lives only in this row, and hides again once the value changes.
 */
function VariableValue({ variable }: { variable: EnvironmentVariable }) {
    const revealValue = useReveal();
    const [revealed, setRevealed] = useState<string | null>(null);
    const [isRevealing, setIsRevealing] = useState(false);

    if (variable.is_locked) {
        return (
            <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                <Lock className="size-3.5" />
                Hidden
            </span>
        );
    }

    if (variable.is_empty) {
        return (
            <span className="text-xs text-muted-foreground italic">empty</span>
        );
    }

    const shown = variable.is_secret ? revealed : variable.value;

    const toggle = async () => {
        if (revealed !== null) {
            setRevealed(null);

            return;
        }

        setIsRevealing(true);
        setRevealed(await revealValue(variable.key));
        setIsRevealing(false);
    };

    return (
        <span className="flex min-w-0 items-center gap-1">
            {shown === null ? (
                <span
                    className="font-mono text-xs tracking-widest text-muted-foreground select-none"
                    aria-label="Hidden value"
                >
                    ••••••••••••
                </span>
            ) : (
                <span className="truncate font-mono text-xs" title={shown}>
                    {shown}
                </span>
            )}
            {variable.is_secret && (
                <Button
                    variant="ghost"
                    size="icon-xs"
                    className="shrink-0"
                    aria-label={
                        revealed === null
                            ? `Reveal ${variable.key}`
                            : `Hide ${variable.key}`
                    }
                    disabled={isRevealing}
                    onClick={() => void toggle()}
                >
                    {isRevealing ? (
                        <Spinner />
                    ) : revealed === null ? (
                        <Eye />
                    ) : (
                        <EyeOff />
                    )}
                </Button>
            )}
        </span>
    );
}

/**
 * Adds a variable, or edits one when `variable` is given. Editing a secret
 * reveals its current value first, so it can be changed rather than retyped.
 */
function VariableDialog({
    variable,
    source,
    onClose,
}: {
    variable: EnvironmentVariable | null;
    source: EnvironmentSource;
    onClose: () => void;
}) {
    const revealValue = useReveal();
    const [key, setKey] = useState('');
    const [value, setValue] = useState(variable?.value ?? '');
    const needsReveal = Boolean(variable?.is_secret && !variable.is_empty);
    const [isRevealing, setIsRevealing] = useState(needsReveal);

    useEffect(() => {
        if (!variable || !needsReveal) {
            return;
        }

        void revealValue(variable.key).then((current) => {
            setValue(current ?? '');
            setIsRevealing(false);
        });
        // Read once, when the dialog opens.
    }, []);

    const keyIsValid = keyPattern.test(key);

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-lg">
                <DialogTitle>
                    {variable ? `Edit ${variable.key}` : 'Add a variable'}
                </DialogTitle>
                <DialogDescription>
                    Saved straight to {savedTo(source)}. Nothing reads it until
                    you apply the environment.
                </DialogDescription>
                <Form
                    {...(variable ? update.form(variable.key) : store.form())}
                    transform={() => (variable ? { value } : { key, value })}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="space-y-4"
                >
                    {({ errors, processing, submit }) => (
                        <>
                            <DialogBody className="space-y-4">
                                {!variable && (
                                    <FormField
                                        id="environment-variable-key"
                                        label="Key"
                                        error={
                                            errors.key ??
                                            (key && !keyIsValid
                                                ? 'Use upper case letters, digits and underscores, starting with a letter.'
                                                : undefined)
                                        }
                                    >
                                        <Input
                                            id="environment-variable-key"
                                            value={key}
                                            onChange={(event) =>
                                                setKey(
                                                    event.target.value.toUpperCase(),
                                                )
                                            }
                                            className="font-mono"
                                            placeholder="MAIL_FROM_NAME"
                                            autoComplete="off"
                                            maxLength={128}
                                            required
                                            autoFocus
                                        />
                                    </FormField>
                                )}
                                <FormField
                                    id="environment-variable-value"
                                    label="Value"
                                    hint={`Type it unquoted; it is quoted as needed. ${referenceHints[source.kind]} Shift+Enter for a new line.`}
                                    error={errors.value}
                                >
                                    {isRevealing ? (
                                        <p className="flex h-18 items-center gap-2 text-sm text-muted-foreground">
                                            <Spinner />
                                            Reading the current value…
                                        </p>
                                    ) : (
                                        <Textarea
                                            id="environment-variable-value"
                                            value={value}
                                            onChange={(event) =>
                                                setValue(event.target.value)
                                            }
                                            onKeyDown={(event) => {
                                                if (
                                                    event.key === 'Enter' &&
                                                    !event.shiftKey
                                                ) {
                                                    event.preventDefault();
                                                    submit();
                                                }
                                            }}
                                            className="font-mono text-xs"
                                            placeholder="Leave empty for an empty value"
                                            autoComplete="off"
                                            spellCheck={false}
                                            autoFocus={Boolean(variable)}
                                        />
                                    )}
                                </FormField>
                            </DialogBody>
                            <DialogFooter className="gap-2">
                                <DialogClose asChild>
                                    <Button variant="secondary" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <SubmitButton
                                    icon={variable ? Check : Plus}
                                    processing={processing}
                                    disabled={
                                        processing ||
                                        isRevealing ||
                                        (!variable && !keyIsValid)
                                    }
                                >
                                    {variable ? 'Save' : 'Add variable'}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function RemoveDialog({
    variable,
    source,
    onClose,
}: {
    variable: EnvironmentVariable;
    source: EnvironmentSource;
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogTitle>Remove {variable.key}?</DialogTitle>
                <DialogDescription>
                    {source.kind === 'file' ? (
                        <>
                            This removes it from the{' '}
                            <code className="font-mono">.env</code>. Once
                            applied, its config falls back to the default. The
                            old file is backed up on the server.
                        </>
                    ) : (
                        `This removes it on ${hostLabels[source.kind]}. Once applied, its config falls back to the default.`
                    )}
                </DialogDescription>
                <Form
                    {...destroy.form(variable.key)}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button variant="destructive" disabled={processing}>
                                Remove
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Makes the running app read the file again: rebuilds the cached config (when
 * there is one) and restarts the queue workers after their current job.
 */
function ApplyDialog({
    meta,
    source,
    onClose,
}: {
    meta: EnvironmentMeta;
    source: EnvironmentSource;
    onClose: () => void;
}) {
    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogTitle>Apply the environment?</DialogTitle>
                {source.kind !== 'file' ? (
                    <DialogBody className="space-y-2 text-sm text-muted-foreground">
                        <p>
                            {hostLabels[source.kind]} deploys MomCRM again with
                            the saved variables. It takes a few minutes, and the
                            old version answers until the new one is up.
                        </p>
                        <p>
                            A wrong database or cache value can stop the new
                            version from starting. Fix it on{' '}
                            {hostLabels[source.kind]} and deploy again.
                        </p>
                    </DialogBody>
                ) : (
                    <DialogBody className="space-y-2 text-sm text-muted-foreground">
                        <p>
                            {meta.config_cached
                                ? "The config is cached, so it's rebuilt from the file now. Every request after that uses the new values."
                                : "The config isn't cached, so web requests already read the file."}
                        </p>
                        <p>
                            Queue workers restart after their current job.
                            Long-running servers keep their old values until
                            they are restarted on the server.
                        </p>
                        <p>
                            A wrong database or cache value can take the app
                            down, and with it this page. Fixing that takes SSH,
                            where the previous files are kept in{' '}
                            <code className="font-mono">
                                storage/app/private/environment-backups
                            </code>
                            .
                        </p>
                    </DialogBody>
                )}
                <Form
                    {...apply.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                >
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button disabled={processing}>Apply</Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export default function Environment({
    variables,
    source,
    meta,
    release,
}: {
    variables: EnvironmentVariable[];
    source: EnvironmentSource;
    meta: EnvironmentMeta;
    release: ReleaseStatus;
}) {
    // No .env and no host to edit instead: anything added would be lost.
    const isUnreachable = source.kind === 'file' && !source.file_exists;
    const [search, setSearch] = useState('');
    const [editing, setEditing] = useState<EnvironmentVariable | null>(null);
    const [adding, setAdding] = useState(false);
    const [removing, setRemoving] = useState<EnvironmentVariable | null>(null);
    const [applying, setApplying] = useState(false);
    const confirmIdentity = useConfirmIdentity();

    // Asked before a dialog opens, so nothing typed in it is lost to the check.
    const onceConfirmed = async (open: () => void) => {
        if (await confirmIdentity()) {
            open();
        }
    };

    // Secrets are searched by name only; their values never reach the page.
    const shown = useMemo(() => {
        const term = search.trim().toLowerCase();

        return term === ''
            ? variables
            : variables.filter((variable) =>
                  `${variable.key} ${variable.value ?? ''}`
                      .toLowerCase()
                      .includes(term),
              );
    }, [search, variables]);

    return (
        <>
            <Head title="Environment" />

            <div className="space-y-6">
                <SettingsHeader
                    icon={FileCog}
                    title="Environment"
                    description={
                        source.kind === 'file'
                            ? "This installation's .env, in file order. Changes are written to the file straight away, but only reach the running app once applied."
                            : `The variables of ${source.name || 'MomCRM'} on ${hostLabels[source.kind]}. Changes are saved there straight away, but only reach the running app once applied, which deploys it again.`
                    }
                    action={
                        !isUnreachable && (
                            <>
                                <Button
                                    size="sm"
                                    variant={
                                        meta.has_pending_changes
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() =>
                                        void onceConfirmed(() =>
                                            setApplying(true),
                                        )
                                    }
                                >
                                    <RotateCw />
                                    {meta.has_pending_changes
                                        ? 'Apply changes'
                                        : 'Apply'}
                                </Button>
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        void onceConfirmed(() =>
                                            setAdding(true),
                                        )
                                    }
                                >
                                    <Plus />
                                    Add variable
                                </Button>
                            </>
                        )
                    }
                >
                    {meta.has_pending_changes ? (
                        <SoftBadge tone="warning">
                            Not applied
                            {meta.changed_at &&
                                ` · changed ${timeAgo(meta.changed_at)}`}
                        </SoftBadge>
                    ) : (
                        meta.applied_at && (
                            <p className="text-xs text-muted-foreground">
                                Applied {timeAgo(meta.applied_at)}
                            </p>
                        )
                    )}
                </SettingsHeader>
                <ReleaseStatusCard release={release} />

                {source.error && source.kind !== 'file' && (
                    <div className="space-y-3 rounded-xl border border-destructive/40 bg-card p-4">
                        <p className="text-sm text-destructive">
                            {source.error}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            To give MomCRM a new token, connect{' '}
                            {hostLabels[source.kind]} again.
                        </p>
                        <ConnectHost host={source.kind} />
                    </div>
                )}

                {isUnreachable && (
                    <div className="space-y-3 rounded-xl border bg-card p-4 shadow-xs">
                        <p className="text-sm">
                            There&apos;s no{' '}
                            <code className="font-mono">.env</code> here, so
                            MomCRM gets its variables from its host.{' '}
                            {source.connectable === 'railway'
                                ? 'Connect Railway once to see and edit them on this page.'
                                : "If that's Coolify, connect it once to see and edit them on this page. Elsewhere, change them where MomCRM is deployed."}
                        </p>
                        <ConnectHost host={source.connectable} />
                    </div>
                )}

                {!isUnreachable && !source.error && (
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Search variables"
                            aria-label="Search variables"
                            className="pl-8"
                        />
                    </div>
                )}

                {isUnreachable || source.error ? null : shown.length === 0 ? (
                    <p className="rounded-lg border border-dashed p-4 text-sm text-muted-foreground">
                        {variables.length === 0
                            ? source.kind === 'file'
                                ? 'The .env file is empty.'
                                : `No variables are set on ${hostLabels[source.kind]}.`
                            : 'No variables match your search.'}
                    </p>
                ) : (
                    <ul className="divide-y rounded-xl border bg-card shadow-xs">
                        {shown.map((variable) => (
                            <li
                                key={variable.key}
                                className="flex min-h-11 items-center gap-3 px-4 py-1.5"
                            >
                                <span
                                    className="w-32 shrink-0 truncate font-mono text-xs font-medium sm:w-64"
                                    title={variable.key}
                                >
                                    {variable.key}
                                </span>
                                <span className="min-w-0 flex-1">
                                    <VariableValue
                                        // Keyed by the value, so a revealed secret hides again once it changes.
                                        key={`${variable.value ?? ''}:${variable.is_empty}`}
                                        variable={variable}
                                    />
                                </span>
                                {!variable.is_locked && (
                                    <span className="flex shrink-0 items-center gap-0.5">
                                        <Button
                                            variant="ghost"
                                            size="icon-xs"
                                            aria-label={`Edit ${variable.key}`}
                                            onClick={() =>
                                                void onceConfirmed(() =>
                                                    setEditing(variable),
                                                )
                                            }
                                        >
                                            <Pencil />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-xs"
                                            className="text-destructive hover:text-destructive"
                                            aria-label={`Remove ${variable.key}`}
                                            onClick={() =>
                                                void onceConfirmed(() =>
                                                    setRemoving(variable),
                                                )
                                            }
                                        >
                                            <Trash2 />
                                        </Button>
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            {(adding || editing) && (
                <VariableDialog
                    variable={editing}
                    source={source}
                    onClose={() => {
                        setAdding(false);
                        setEditing(null);
                    }}
                />
            )}

            {removing && (
                <RemoveDialog
                    variable={removing}
                    source={source}
                    onClose={() => setRemoving(null)}
                />
            )}

            {applying && (
                <ApplyDialog
                    meta={meta}
                    source={source}
                    onClose={() => setApplying(false)}
                />
            )}
        </>
    );
}
