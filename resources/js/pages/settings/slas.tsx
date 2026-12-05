import { Head } from '@inertiajs/react';
import { Building2, Clock, Pencil, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import ConfirmDelete from '@/components/confirm-delete';
import Heading from '@/components/heading';
import SlaPolicyDialog from '@/components/slas/sla-policy-dialog';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import { formatDuration } from '@/lib/duration';
import { hueStyle } from '@/lib/colors';
import { destroy } from '@/routes/sla-policies';
import type { Choice, SlaPolicy } from '@/types';

type Named = { id: string; name: string };

type Editing = { policy: SlaPolicy } | 'new' | null;

function PolicyRow({
    policy,
    priorities,
    scheduleName,
    onEdit,
    onDelete,
}: {
    policy: SlaPolicy;
    priorities: Choice[];
    scheduleName: string | null;
    onEdit: () => void;
    onDelete: () => void;
}) {
    const timed = priorities.filter((priority) => {
        const target = policy.targets[priority.id];

        return (
            target && (target.response !== null || target.resolution !== null)
        );
    });
    const companies = policy.customer_ids.length;

    return (
        <li className="space-y-3 p-4">
            <div className="flex items-start gap-3">
                <div className="min-w-0 flex-1">
                    <div className="flex items-center gap-2">
                        <p className="truncate text-sm font-medium">
                            {policy.name}
                        </p>
                        {policy.is_default && (
                            <SoftBadge tone="primary">Default</SoftBadge>
                        )}
                    </div>
                    <p className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                        <span className="inline-flex items-center gap-1">
                            <Clock className="size-3" />
                            {scheduleName ?? 'Around the clock'} ·{' '}
                            {policy.timezone.replaceAll('_', ' ')}
                        </span>
                        <span className="inline-flex items-center gap-1">
                            <Building2 className="size-3" />
                            {policy.is_default
                                ? companies > 0
                                    ? `Every company without its own, and ${companies} more`
                                    : 'Every company without its own'
                                : companies === 1
                                  ? '1 company'
                                  : `${companies} companies`}
                        </span>
                    </p>
                </div>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label={`Edit ${policy.name}`}
                    onClick={onEdit}
                >
                    <Pencil />
                </Button>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    aria-label={`Delete ${policy.name}`}
                    onClick={onDelete}
                >
                    <Trash2 />
                </Button>
            </div>

            {timed.length === 0 ? (
                <p className="text-xs text-muted-foreground">
                    No targets yet: tickets on this policy aren&apos;t timed.
                </p>
            ) : (
                <div className="flex flex-wrap gap-2">
                    {timed.map((priority) => {
                        const target = policy.targets[priority.id];

                        return (
                            <div
                                key={priority.id}
                                className="inline-flex items-center gap-2 rounded-md border bg-background px-2.5 py-1 text-xs"
                            >
                                <span
                                    aria-hidden
                                    className="size-1.5 rounded-full hue-dot"
                                    style={hueStyle(priority.hue)}
                                />
                                <span className="font-medium">
                                    {priority.name}
                                </span>
                                <span className="text-muted-foreground tabular-nums">
                                    {target.response !== null
                                        ? `reply ${formatDuration(target.response)}`
                                        : 'no reply target'}
                                    {' · '}
                                    {target.resolution !== null
                                        ? `resolve ${formatDuration(target.resolution)}`
                                        : 'no resolve target'}
                                </span>
                            </div>
                        );
                    })}
                </div>
            )}
        </li>
    );
}

export default function Slas({
    policies,
    priorities,
    workSchedules,
    customers,
    timezone,
}: {
    policies: SlaPolicy[];
    priorities: Choice[];
    workSchedules: Named[];
    customers: Named[];
    timezone: string;
}) {
    const [editing, setEditing] = useState<Editing>(null);
    const [deleting, setDeleting] = useState<SlaPolicy | null>(null);
    const schedules = new Map(
        workSchedules.map((schedule) => [schedule.id, schedule.name]),
    );
    const editedId =
        editing !== null && editing !== 'new' ? editing.policy.id : null;

    // Which policy each company is on, leaving out the one being edited.
    const takenBy = useMemo(() => {
        const map = new Map<string, string>();

        for (const policy of policies) {
            if (policy.id !== editedId) {
                for (const id of policy.customer_ids) {
                    map.set(id, policy.name);
                }
            }
        }

        return map;
    }, [policies, editedId]);

    return (
        <>
            <Head title="SLAs" />

            <h1 className="sr-only">SLAs</h1>

            <div className="space-y-6">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        variant="small"
                        title="SLAs"
                        description="How soon each ticket must get a first reply and be resolved. A company is held to its own policy, or else the default. Tickets show a clock that turns amber near the deadline and red once it's missed, and the assignee is warned half an hour before."
                    />
                    <Button
                        size="sm"
                        className="shrink-0"
                        onClick={() => setEditing('new')}
                    >
                        <Plus />
                        Add policy
                    </Button>
                </div>

                {policies.length === 0 ? (
                    <div className="rounded-lg border border-dashed p-6 text-sm">
                        <p className="font-medium">No SLA policies yet.</p>
                        <p className="mt-1 text-muted-foreground">
                            Start with a default, such as a first reply within 1
                            hour and resolution within 8 working hours for
                            urgent tickets, then give companies on a premium
                            plan a policy of their own.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y rounded-lg border bg-card shadow-xs">
                        {policies.map((policy) => (
                            <PolicyRow
                                key={policy.id}
                                policy={policy}
                                priorities={priorities}
                                scheduleName={
                                    policy.work_schedule_id
                                        ? (schedules.get(
                                              policy.work_schedule_id,
                                          ) ?? null)
                                        : null
                                }
                                onEdit={() => setEditing({ policy })}
                                onDelete={() => setDeleting(policy)}
                            />
                        ))}
                    </ul>
                )}

                <p className="text-xs text-muted-foreground">
                    Changes apply to tickets raised from now on, and to tickets
                    whose priority or company changes. Subtasks and tickets
                    without a company aren&apos;t timed.
                </p>
            </div>

            <SlaPolicyDialog
                key={
                    editing === null
                        ? 'closed'
                        : editing === 'new'
                          ? 'new'
                          : editing.policy.id
                }
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                policy={
                    editing !== null && editing !== 'new'
                        ? editing.policy
                        : undefined
                }
                priorities={priorities}
                workSchedules={workSchedules}
                customers={customers}
                timezone={timezone}
                takenBy={takenBy}
            />

            {deleting && (
                <ConfirmDelete
                    action={destroy.form(deleting.id)}
                    title={`Delete ${deleting.name}?`}
                    description={
                        deleting.is_default
                            ? 'Companies without a policy of their own will no longer be timed. Tickets already timed keep their deadlines.'
                            : 'Its companies go back to the default policy. Tickets already timed keep their deadlines.'
                    }
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    onSuccess={() => setDeleting(null)}
                />
            )}
        </>
    );
}
