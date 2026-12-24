import { router } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import BroadcastPreview from '@/components/broadcasts/broadcast-preview';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { splitWait, WAIT_UNITS } from '@/components/sequences/sequence-meta';
import type {
    SequenceStep,
    WaitUnit,
} from '@/components/sequences/sequence-meta';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { preview } from '@/routes/sequences';
import { store, update } from '@/routes/sequences/steps';

type Errors = Partial<Record<'delay_minutes' | 'subject' | 'body', string>>;

/**
 * Where one email of a sequence is written: how long it waits, its subject
 * and its body in Markdown, beside the email as it will look. Given a step
 * it changes that one; without one it adds an email to the end.
 */
export default function SequenceStepDialog({
    sequenceId,
    step,
    isFirst,
    mergeFields,
    onClose,
}: {
    sequenceId: string;
    /** The step being changed; null to add one. */
    step: SequenceStep | null;
    /** Whether it is the sequence's first email, which waits from joining. */
    isFirst: boolean;
    /** The merge fields a subject and a body may hold. */
    mergeFields: string[];
    onClose: () => void;
}) {
    const wait = splitWait(step?.delay_minutes ?? (isFirst ? 0 : 2880));
    const [amount, setAmount] = useState(String(wait.amount));
    const [unit, setUnit] = useState<WaitUnit>(wait.unit);
    const [subject, setSubject] = useState(step?.subject ?? '');
    const [body, setBody] = useState(step?.body ?? '');
    const [errors, setErrors] = useState<Errors>({});
    const [isSaving, setIsSaving] = useState(false);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const data = {
            delay_minutes: Math.round(Number(amount || 0) * WAIT_UNITS[unit]),
            subject,
            body,
        };
        const options = {
            preserveScroll: true,
            onStart: () => setIsSaving(true),
            onFinish: () => setIsSaving(false),
            onSuccess: onClose,
            onError: (failed: Errors) => setErrors(failed),
        };

        if (step) {
            router.put(
                update.url({ sequence: sequenceId, step: step.id }),
                data,
                options,
            );
        } else {
            router.post(store.url(sequenceId), data, options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[92vh] overflow-y-auto sm:max-w-5xl">
                <DialogTitle>
                    {step ? 'Change email' : 'Add an email'}
                </DialogTitle>
                <DialogDescription>
                    {step?.has_gone
                        ? 'People who have already had this email are not sent it again.'
                        : 'It goes to each person in turn, after the wait you set.'}
                </DialogDescription>
                <form onSubmit={submit}>
                    <div className="grid gap-5 lg:grid-cols-2">
                        <div className="space-y-5">
                            <FormField
                                id="step-wait"
                                label="Send it"
                                error={errors.delay_minutes}
                                hint={
                                    isFirst
                                        ? 'Counted from when the person joins. Nought sends it straight away.'
                                        : 'Counted from when the email before it was sent.'
                                }
                            >
                                <div className="flex items-center gap-2">
                                    <Input
                                        id="step-wait"
                                        type="number"
                                        min={0}
                                        step={1}
                                        value={amount}
                                        onChange={(event) =>
                                            setAmount(event.target.value)
                                        }
                                        className="w-24"
                                        aria-invalid={Boolean(
                                            errors.delay_minutes,
                                        )}
                                    />
                                    <NativeSelect
                                        aria-label="Unit"
                                        value={unit}
                                        onChange={(event) =>
                                            setUnit(
                                                event.target.value as WaitUnit,
                                            )
                                        }
                                        className="w-32"
                                    >
                                        <option value="minutes">minutes</option>
                                        <option value="hours">hours</option>
                                        <option value="days">days</option>
                                    </NativeSelect>
                                    <span className="text-sm text-muted-foreground">
                                        after{' '}
                                        {isFirst
                                            ? 'they join'
                                            : 'the email before'}
                                    </span>
                                </div>
                            </FormField>

                            <FormField
                                id="step-subject"
                                label="Subject"
                                error={errors.subject}
                            >
                                <Input
                                    id="step-subject"
                                    value={subject}
                                    onChange={(event) =>
                                        setSubject(event.target.value)
                                    }
                                    maxLength={200}
                                    placeholder="What the email is about"
                                    aria-invalid={Boolean(errors.subject)}
                                />
                            </FormField>

                            <FormField
                                id="step-body"
                                label="Email"
                                error={errors.body}
                            >
                                <Textarea
                                    id="step-body"
                                    value={body}
                                    onChange={(event) =>
                                        setBody(event.target.value)
                                    }
                                    placeholder={
                                        'Hi {{first_name|there}},\n\nWrite your email here.'
                                    }
                                    className="min-h-64 font-mono text-[13px]"
                                    aria-invalid={Boolean(errors.body)}
                                />
                                <p className="text-xs text-muted-foreground">
                                    Written in Markdown. Each person&apos;s own
                                    details take the place of{' '}
                                    {mergeFields.map((field, position) => (
                                        <span key={field}>
                                            {position > 0 && ', '}
                                            <code>{`{{${field}}}`}</code>
                                        </span>
                                    ))}
                                    ; <code>{'{{first_name|there}}'}</code> says
                                    &ldquo;there&rdquo; to someone with no first
                                    name. The unsubscribe link is added for you.
                                </p>
                            </FormField>

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={onClose}
                                >
                                    Cancel
                                </Button>
                                <Button type="submit" disabled={isSaving}>
                                    {step ? 'Save email' : 'Add email'}
                                </Button>
                            </DialogFooter>
                        </div>

                        <BroadcastPreview
                            url={preview.url(sequenceId)}
                            subject={subject}
                            body={body}
                        />
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    );
}
