import { router } from '@inertiajs/react';
import { FlaskConical, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import DeleteEmailSequenceStepController from '@/actions/App/EmailSequenceStep/Controllers/DeleteEmailSequenceStepController';
import { shareOfSent } from '@/components/broadcasts/broadcast-meta';
import ConfirmDelete from '@/components/confirm-delete';
import {
    describeCondition,
    describeWait,
} from '@/components/sequences/sequence-meta';
import type { SequenceStep } from '@/components/sequences/sequence-meta';
import SequenceStepDialog from '@/components/sequences/sequence-step-dialog';
import { Button } from '@/components/ui/button';
import { test } from '@/routes/sequences/steps';

/**
 * A sequence's emails in the order people come to them, each with how long
 * it waits, who it is for and how it has gone. Those who may send
 * marketing emails add an email to the end, change any of them, send
 * themselves a test and take out one nobody has reached.
 */
export default function SequenceSteps({
    sequenceId,
    steps,
    mergeFields,
    canManage,
    enabled,
}: {
    sequenceId: string;
    steps: SequenceStep[];
    mergeFields: string[];
    canManage: boolean;
    /** Whether this installation sends marketing emails at all. */
    enabled: boolean;
}) {
    // The step being changed, "new" to add one, or null when the dialog is shut.
    const [editing, setEditing] = useState<SequenceStep | 'new' | null>(null);
    const [deleting, setDeleting] = useState<SequenceStep | null>(null);

    const sendTest = (step: SequenceStep) =>
        router.post(
            test.url({ sequence: sequenceId, step: step.id }),
            {},
            {
                preserveScroll: true,
                onError: (errors) =>
                    toast.error(Object.values(errors)[0] ?? 'It was not sent.'),
            },
        );

    return (
        <section className="space-y-3">
            <div className="flex items-center justify-between gap-2">
                <h2 className="text-sm font-semibold">Emails</h2>
                {canManage && (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => setEditing('new')}
                    >
                        <Plus />
                        Add email
                    </Button>
                )}
            </div>

            {steps.length === 0 ? (
                <p className="rounded-lg border bg-card px-3.5 py-6 text-center text-sm text-muted-foreground">
                    No emails yet.{' '}
                    {canManage &&
                        'Add the first one people get when they join.'}
                </p>
            ) : (
                <ol className="space-y-2">
                    {steps.map((step, position) => {
                        const condition = describeCondition(step, steps);

                        return (
                            <li
                                key={step.id}
                                className="flex gap-3 rounded-lg border bg-card px-3.5 py-3"
                            >
                                <span className="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold tabular-nums">
                                    {position + 1}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="text-xs text-muted-foreground">
                                        {describeWait(
                                            step.delay_minutes,
                                            position === 0,
                                        )}
                                        {condition && (
                                            <span className="text-foreground">
                                                {'  ·  '}
                                                {condition}
                                            </span>
                                        )}
                                    </div>
                                    <div className="truncate text-sm font-medium">
                                        {step.subject}
                                    </div>
                                    <div className="mt-1 text-xs text-muted-foreground tabular-nums">
                                        {step.has_gone
                                            ? [
                                                  `Sent ${step.stats.sent}`,
                                                  `Opened ${shareOfSent(step.stats.opened, step.stats.sent)}`,
                                                  `Clicked ${shareOfSent(step.stats.clicked, step.stats.sent)}`,
                                                  step.stats.failed > 0
                                                      ? `Not sent ${step.stats.failed}`
                                                      : null,
                                                  step.stats.skipped > 0
                                                      ? `Passed by ${step.stats.skipped}`
                                                      : null,
                                                  step.stats.bounced > 0
                                                      ? `Bounced ${shareOfSent(step.stats.bounced, step.stats.sent)}`
                                                      : null,
                                                  step.stats.complained > 0
                                                      ? `Reported as spam ${shareOfSent(step.stats.complained, step.stats.sent)}`
                                                      : null,
                                              ]
                                                  .filter(Boolean)
                                                  .join('  ·  ')
                                            : 'Nobody has reached it yet'}
                                    </div>
                                </div>
                                {canManage && (
                                    <div className="flex shrink-0 items-start gap-0.5">
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            aria-label={`Send me a test of email ${position + 1}`}
                                            title="Send me a test"
                                            disabled={!enabled}
                                            onClick={() => sendTest(step)}
                                        >
                                            <FlaskConical className="size-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            aria-label={`Change email ${position + 1}`}
                                            title="Change"
                                            onClick={() => setEditing(step)}
                                        >
                                            <Pencil className="size-4" />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            aria-label={`Remove email ${position + 1}`}
                                            title={
                                                step.has_gone
                                                    ? 'People have reached it, so it stays'
                                                    : 'Remove'
                                            }
                                            disabled={step.has_gone}
                                            onClick={() => setDeleting(step)}
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </div>
                                )}
                            </li>
                        );
                    })}
                </ol>
            )}

            {editing && (
                <SequenceStepDialog
                    sequenceId={sequenceId}
                    step={editing === 'new' ? null : editing}
                    earlier={
                        editing === 'new'
                            ? steps
                            : steps.slice(
                                  0,
                                  steps.findIndex(
                                      (step) => step.id === editing.id,
                                  ),
                              )
                    }
                    mergeFields={mergeFields}
                    onClose={() => setEditing(null)}
                />
            )}

            {deleting && (
                <ConfirmDelete
                    action={DeleteEmailSequenceStepController.form({
                        sequence: sequenceId,
                        step: deleting.id,
                    })}
                    title={`Remove “${deleting.subject}”?`}
                    description="The emails after it each move up one place."
                    confirmLabel="Remove"
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setDeleting(null)}
                    onSuccess={() => setDeleting(null)}
                />
            )}
        </section>
    );
}
