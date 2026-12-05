import { Form } from '@inertiajs/react';
import { Check, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import StatusPill from '@/components/status-pill';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDuration, parseDuration } from '@/lib/duration';
import { cn } from '@/lib/utils';
import { store, update } from '@/routes/sla-policies';
import type { Choice, SlaPolicy } from '@/types';

type Named = { id: string; name: string };

/** Every time zone the browser knows, e.g. "Australia/Perth". */
const timezones: string[] = Intl.supportedValuesOf('timeZone');

/**
 * A target as people type it ("30m", "4h", "1h 30m"), sent as minutes.
 * Blank means the priority isn't timed for this target.
 */
function TargetInput({
    id,
    name,
    label,
    initial,
    placeholder,
    onValidChange,
    error,
}: {
    id: string;
    name: string;
    label: string;
    initial: number | null;
    placeholder: string;
    onValidChange: (valid: boolean) => void;
    error?: string;
}) {
    const [text, setText] = useState(
        initial === null ? '' : formatDuration(initial),
    );
    const minutes = parseDuration(text);
    const invalid = text.trim() !== '' && (minutes === null || minutes < 1);

    return (
        <div className="grid gap-1">
            <Input
                id={id}
                aria-label={label}
                value={text}
                placeholder={placeholder}
                aria-invalid={invalid || Boolean(error)}
                inputMode="text"
                className="h-8 tabular-nums"
                onChange={(event) => {
                    const next = event.target.value;
                    const parsed = parseDuration(next);
                    setText(next);
                    onValidChange(
                        next.trim() === '' || (parsed !== null && parsed >= 1),
                    );
                }}
            />
            <input
                type="hidden"
                name={name}
                value={invalid || minutes === null ? '' : minutes}
            />
            {error && <InputError message={error} />}
        </div>
    );
}

/**
 * Adds an SLA policy or edits one: the hours it counts in, a first-response
 * and a resolution target for each priority, and the companies held to it.
 */
export default function SlaPolicyDialog({
    open,
    onOpenChange,
    policy,
    priorities,
    workSchedules,
    customers,
    timezone,
    takenBy,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    policy?: SlaPolicy;
    priorities: Choice[];
    workSchedules: Named[];
    customers: Named[];
    /** The time zone a new policy starts in: the viewer's own. */
    timezone: string;
    /** Which other policy each company is on now, by company id. */
    takenBy: Map<string, string>;
}) {
    const [isDefault, setIsDefault] = useState(policy?.is_default ?? false);
    const [chosen, setChosen] = useState<Set<string>>(
        new Set(policy?.customer_ids ?? []),
    );
    const [search, setSearch] = useState('');
    const [invalid, setInvalid] = useState<Set<string>>(new Set());
    const zones = timezones.includes(policy?.timezone ?? timezone)
        ? timezones
        : [policy?.timezone ?? timezone, ...timezones];

    const shown = useMemo(() => {
        const term = search.trim().toLowerCase();
        const matching = customers.filter((customer) =>
            customer.name.toLowerCase().includes(term),
        );

        // The chosen ones first, so they're easy to review.
        return [
            ...matching.filter((customer) => chosen.has(customer.id)),
            ...matching.filter((customer) => !chosen.has(customer.id)),
        ];
    }, [customers, search, chosen]);

    const markValid = (key: string) => (valid: boolean) =>
        setInvalid((current) => {
            const next = new Set(current);

            if (valid) {
                next.delete(key);
            } else {
                next.add(key);
            }

            return next;
        });

    const toggle = (id: string, on: boolean) =>
        setChosen((current) => {
            const next = new Set(current);

            if (on) {
                next.add(id);
            } else {
                next.delete(id);
            }

            return next;
        });

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-xl">
                <DialogTitle>
                    {policy ? `Edit ${policy.name}` : 'New SLA policy'}
                </DialogTitle>
                <DialogDescription>
                    How soon a ticket must get its first reply and be resolved,
                    by priority. Leave a target blank to not time it.
                </DialogDescription>
                <Form
                    {...(policy ? update.form(policy.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ errors, processing }) => (
                        <>
                            <DialogBody className="space-y-5">
                                <FormField
                                    id="sla-name"
                                    label="Name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="sla-name"
                                        name="name"
                                        defaultValue={policy?.name ?? ''}
                                        placeholder="Standard support"
                                        required
                                        autoFocus
                                    />
                                </FormField>

                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="sla-hours"
                                        label="Counts during"
                                        hint="Holidays are skipped."
                                        error={errors.work_schedule_id}
                                    >
                                        <NativeSelect
                                            id="sla-hours"
                                            name="work_schedule_id"
                                            defaultValue={
                                                policy?.work_schedule_id ?? ''
                                            }
                                        >
                                            <option value="">
                                                Around the clock
                                            </option>
                                            {workSchedules.map((schedule) => (
                                                <option
                                                    key={schedule.id}
                                                    value={schedule.id}
                                                >
                                                    {schedule.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="sla-timezone"
                                        label="Time zone"
                                        error={errors.timezone}
                                    >
                                        <NativeSelect
                                            id="sla-timezone"
                                            name="timezone"
                                            defaultValue={
                                                policy?.timezone ?? timezone
                                            }
                                        >
                                            {zones.map((zone) => (
                                                <option key={zone} value={zone}>
                                                    {zone.replaceAll('_', ' ')}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                </div>

                                <div className="grid gap-2">
                                    <Label>Targets</Label>
                                    {priorities.length === 0 ? (
                                        <p className="rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                                            Add ticket priorities in Workflow
                                            first: targets are set per priority.
                                        </p>
                                    ) : (
                                        <div className="overflow-hidden rounded-lg border">
                                            <div className="grid grid-cols-[minmax(0,1fr)_7rem_7rem] gap-3 border-b bg-muted/50 px-3 py-2 text-xs font-medium text-muted-foreground">
                                                <span>Priority</span>
                                                <span>First response</span>
                                                <span>Resolution</span>
                                            </div>
                                            {priorities.map((priority) => {
                                                const target =
                                                    policy?.targets[
                                                        priority.id
                                                    ];

                                                return (
                                                    <div
                                                        key={priority.id}
                                                        className="grid grid-cols-[minmax(0,1fr)_7rem_7rem] items-start gap-3 border-b px-3 py-2 last:border-0"
                                                    >
                                                        <div className="flex h-8 items-center">
                                                            <StatusPill
                                                                hue={
                                                                    priority.hue
                                                                }
                                                            >
                                                                {priority.name}
                                                            </StatusPill>
                                                        </div>
                                                        <TargetInput
                                                            id={`sla-${priority.id}-response`}
                                                            name={`targets[${priority.id}][response]`}
                                                            label={`${priority.name}: first response`}
                                                            initial={
                                                                target?.response ??
                                                                null
                                                            }
                                                            placeholder="Not timed"
                                                            onValidChange={markValid(
                                                                `${priority.id}-response`,
                                                            )}
                                                            error={
                                                                errors[
                                                                    `targets.${priority.id}.response`
                                                                ]
                                                            }
                                                        />
                                                        <TargetInput
                                                            id={`sla-${priority.id}-resolution`}
                                                            name={`targets[${priority.id}][resolution]`}
                                                            label={`${priority.name}: resolution`}
                                                            initial={
                                                                target?.resolution ??
                                                                null
                                                            }
                                                            placeholder="Not timed"
                                                            onValidChange={markValid(
                                                                `${priority.id}-resolution`,
                                                            )}
                                                            error={
                                                                errors[
                                                                    `targets.${priority.id}.resolution`
                                                                ]
                                                            }
                                                        />
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    )}
                                    <p className="text-xs text-muted-foreground">
                                        {invalid.size > 0
                                            ? 'Write targets as 30m, 4h or 1h 30m.'
                                            : 'Counted from when a ticket is raised. A first response is a reply to the client; internal notes don’t count.'}
                                    </p>
                                    <InputError message={errors.targets} />
                                </div>

                                <div className="flex items-start gap-2">
                                    <input
                                        type="hidden"
                                        name="is_default"
                                        value={isDefault ? '1' : '0'}
                                    />
                                    <Checkbox
                                        id="sla-default"
                                        checked={isDefault}
                                        onCheckedChange={(checked) =>
                                            setIsDefault(checked === true)
                                        }
                                    />
                                    <div className="grid gap-0.5">
                                        <Label
                                            htmlFor="sla-default"
                                            className="font-normal"
                                        >
                                            The default policy
                                        </Label>
                                        <p className="text-xs text-muted-foreground">
                                            For every company not on a policy of
                                            its own.
                                        </p>
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <div className="flex items-baseline justify-between gap-3">
                                        <Label htmlFor="sla-company-search">
                                            Companies on this policy
                                        </Label>
                                        <span className="text-xs text-muted-foreground tabular-nums">
                                            {chosen.size} chosen
                                        </span>
                                    </div>
                                    {[...chosen].map((id) => (
                                        <input
                                            key={id}
                                            type="hidden"
                                            name="customer_ids[]"
                                            value={id}
                                        />
                                    ))}
                                    {customers.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            No companies yet.
                                        </p>
                                    ) : (
                                        <div className="overflow-hidden rounded-lg border">
                                            <div className="relative border-b">
                                                <Search className="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-muted-foreground" />
                                                <input
                                                    id="sla-company-search"
                                                    value={search}
                                                    onChange={(event) =>
                                                        setSearch(
                                                            event.target.value,
                                                        )
                                                    }
                                                    placeholder="Find a company"
                                                    className="h-9 w-full bg-transparent pr-3 pl-8 text-sm outline-none placeholder:text-muted-foreground"
                                                />
                                            </div>
                                            <ul className="max-h-44 overflow-y-auto py-1">
                                                {shown.map((customer) => {
                                                    const other = takenBy.get(
                                                        customer.id,
                                                    );
                                                    const checked = chosen.has(
                                                        customer.id,
                                                    );

                                                    return (
                                                        <li key={customer.id}>
                                                            <label
                                                                className={cn(
                                                                    'flex cursor-pointer items-center gap-2.5 px-3 py-1.5 text-sm hover:bg-muted/60',
                                                                    checked &&
                                                                        'font-medium',
                                                                )}
                                                            >
                                                                <Checkbox
                                                                    checked={
                                                                        checked
                                                                    }
                                                                    onCheckedChange={(
                                                                        on,
                                                                    ) =>
                                                                        toggle(
                                                                            customer.id,
                                                                            on ===
                                                                                true,
                                                                        )
                                                                    }
                                                                />
                                                                <span className="min-w-0 flex-1 truncate">
                                                                    {
                                                                        customer.name
                                                                    }
                                                                </span>
                                                                {other &&
                                                                    !checked && (
                                                                        <span className="shrink-0 text-xs font-normal text-muted-foreground">
                                                                            On{' '}
                                                                            {
                                                                                other
                                                                            }
                                                                        </span>
                                                                    )}
                                                            </label>
                                                        </li>
                                                    );
                                                })}
                                                {shown.length === 0 && (
                                                    <li className="px-3 py-2 text-sm text-muted-foreground">
                                                        No company matches.
                                                    </li>
                                                )}
                                            </ul>
                                        </div>
                                    )}
                                    <InputError message={errors.customer_ids} />
                                </div>
                            </DialogBody>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <SubmitButton
                                    icon={policy ? Check : Plus}
                                    processing={processing}
                                    disabled={invalid.size > 0}
                                >
                                    {policy ? 'Save policy' : 'Add policy'}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
