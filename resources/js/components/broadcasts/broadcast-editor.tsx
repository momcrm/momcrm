import { router, useForm } from '@inertiajs/react';
import { CalendarClock, FlaskConical, Save, Send } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';
import BroadcastPreview from '@/components/broadcasts/broadcast-preview';
import { MarketingConsent } from '@/components/broadcasts/marketing-sender';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { preview, send, test, update } from '@/routes/broadcasts';
import { index as segmentsIndex } from '@/routes/segments';

/** A segment a broadcast can go to. */
export type BroadcastSegment = {
    id: string;
    name: string;
    target_label: string;
    /** At how many addresses its people can be sent marketing emails now. */
    emailable: number;
};

export type BroadcastDraft = {
    id: string;
    subject: string;
    body: string;
    reply_to: string | null;
    segment_id: string | null;
};

type Errors = Partial<
    Record<
        | 'subject'
        | 'body'
        | 'reply_to'
        | 'segment_id'
        | 'scheduled_at'
        | 'consent'
        | 'broadcast',
        string
    >
>;

/** A datetime-local value an hour from now, on the reader's own clock. */
function inAnHour(): string {
    const date = new Date(Date.now() + 60 * 60 * 1000);

    date.setMinutes(date.getMinutes() - date.getTimezoneOffset(), 0, 0);

    return date.toISOString().slice(0, 16);
}

/**
 * Where a draft is written: its subject, the segment it goes to, where
 * answers go and its body in Markdown, beside the email as it will look.
 * From here it is saved, sent as a test to whoever is writing it, sent to
 * its segment at once, or scheduled. Sending saves the draft first, so
 * what goes out is what is on the page.
 */
export default function BroadcastEditor({
    broadcast,
    segments,
    mergeFields,
    fromAddress,
    enabled,
}: {
    broadcast: BroadcastDraft;
    segments: BroadcastSegment[];
    /** The merge fields a subject and a body may hold. */
    mergeFields: string[];
    /** The address every broadcast is sent from. */
    fromAddress: string;
    /** Whether this installation sends broadcasts at all. */
    enabled: boolean;
}) {
    const form = useForm({
        subject: broadcast.subject,
        body: broadcast.body,
        reply_to: broadcast.reply_to ?? '',
        segment_id: broadcast.segment_id ?? '',
    });
    const [sendErrors, setSendErrors] = useState<Errors>({});
    const [isConfirming, setIsConfirming] = useState(false);
    const [isScheduling, setIsScheduling] = useState(false);
    const [scheduledAt, setScheduledAt] = useState(inAnHour);
    const [hasConsent, setHasConsent] = useState(false);
    const [isBusy, setIsBusy] = useState(false);
    const errors: Errors = { ...sendErrors, ...form.errors };
    const segment = segments.find((item) => item.id === form.data.segment_id);

    /** Saves the draft when it has changed, then goes on. */
    const saveThen = (next: () => void) => {
        setSendErrors({});

        if (!form.isDirty) {
            next();

            return;
        }

        form.transform((data) => ({
            ...data,
            segment_id: data.segment_id === '' ? null : data.segment_id,
        }));
        form.put(update.url(broadcast.id), {
            preserveScroll: true,
            onSuccess: () => {
                form.setDefaults();
                next();
            },
            // What is wrong is said beside the field, so the dialogs get out of the way.
            onError: () => {
                setIsConfirming(false);
                setIsScheduling(false);
            },
        });
    };

    const post = (url: string, data: Record<string, string | boolean> = {}) =>
        router.post(url, data, {
            preserveScroll: true,
            onStart: () => setIsBusy(true),
            onFinish: () => setIsBusy(false),
            onSuccess: () => {
                setIsConfirming(false);
                setIsScheduling(false);
            },
            onError: (failed) => {
                setSendErrors(failed);

                // What is missing in the dialog is said in the dialog.
                if (!failed.consent) {
                    setIsConfirming(false);
                }

                if (failed.broadcast) {
                    toast.error(failed.broadcast);
                }

                if (!failed.scheduled_at && !failed.consent) {
                    setIsScheduling(false);
                }
            },
        });

    /** Opens a dialog that asks for consent, each time anew. */
    const ask = (open: (isOpen: boolean) => void) => {
        setHasConsent(false);
        setSendErrors({});
        open(true);
    };

    const save = (event: FormEvent) => {
        event.preventDefault();
        saveThen(() => {});
    };

    const schedule = (event: FormEvent) => {
        event.preventDefault();
        saveThen(() =>
            post(send.url(broadcast.id), {
                scheduled_at: new Date(scheduledAt).toISOString(),
                consent: hasConsent,
            }),
        );
    };

    const isWorking = form.processing || isBusy;

    return (
        <>
            <div className="grid gap-5 lg:grid-cols-2">
                <form onSubmit={save} className="space-y-5">
                    <FormField
                        id="broadcast-subject"
                        label="Subject"
                        error={errors.subject}
                    >
                        <Input
                            id="broadcast-subject"
                            value={form.data.subject}
                            onChange={(event) =>
                                form.setData('subject', event.target.value)
                            }
                            maxLength={200}
                            placeholder="What the email is about"
                            aria-invalid={Boolean(errors.subject)}
                        />
                    </FormField>

                    <FormField
                        id="broadcast-segment"
                        label="To"
                        error={errors.segment_id}
                        hint={
                            segment
                                ? `${segment.emailable} ${segment.emailable === 1 ? 'address' : 'addresses'} can be emailed now. Who gets it is worked out when sending begins.`
                                : undefined
                        }
                    >
                        {segments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                You have no segments yet.{' '}
                                <a
                                    href={segmentsIndex.url()}
                                    className="underline"
                                >
                                    Save one
                                </a>{' '}
                                from your leads or contacts first.
                            </p>
                        ) : (
                            <NativeSelect
                                id="broadcast-segment"
                                value={form.data.segment_id}
                                onChange={(event) =>
                                    form.setData(
                                        'segment_id',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={Boolean(errors.segment_id)}
                            >
                                <option value="">Pick a segment</option>
                                {segments.map((item) => (
                                    <option key={item.id} value={item.id}>
                                        {item.name} ({item.target_label})
                                    </option>
                                ))}
                            </NativeSelect>
                        )}
                    </FormField>

                    <FormField
                        id="broadcast-reply_to"
                        label="Replies go to"
                        error={errors.reply_to}
                        hint={`It is sent from ${fromAddress} in your team's name.`}
                    >
                        <Input
                            id="broadcast-reply_to"
                            type="email"
                            value={form.data.reply_to}
                            onChange={(event) =>
                                form.setData('reply_to', event.target.value)
                            }
                            placeholder="you@yourcompany.com"
                            aria-invalid={Boolean(errors.reply_to)}
                        />
                    </FormField>

                    <FormField
                        id="broadcast-body"
                        label="Email"
                        error={errors.body}
                    >
                        <Textarea
                            id="broadcast-body"
                            value={form.data.body}
                            onChange={(event) =>
                                form.setData('body', event.target.value)
                            }
                            placeholder={
                                'Hi {{first_name|there}},\n\nWrite your email here.'
                            }
                            className="min-h-72 font-mono text-[13px]"
                            aria-invalid={Boolean(errors.body)}
                        />
                        <p className="text-xs text-muted-foreground">
                            Written in Markdown: **bold**, # Heading, [a
                            link](https://example.com). Each person&apos;s own
                            details take the place of{' '}
                            {mergeFields.map((field, position) => (
                                <span key={field}>
                                    {position > 0 && ', '}
                                    <code>{`{{${field}}}`}</code>
                                </span>
                            ))}
                            . Write <code>{'{{first_name|there}}'}</code> to say
                            &ldquo;there&rdquo; to someone with no first name.
                            The unsubscribe link is added for you.
                        </p>
                    </FormField>

                    <div className="flex flex-wrap items-center gap-2">
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={isWorking || !form.isDirty}
                        >
                            <Save />
                            Save draft
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isWorking || !enabled}
                            onClick={() =>
                                saveThen(() => post(test.url(broadcast.id)))
                            }
                        >
                            <FlaskConical />
                            Send me a test
                        </Button>
                        <span className="flex-1" />
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isWorking || !enabled}
                            onClick={() => ask(setIsScheduling)}
                        >
                            <CalendarClock />
                            Schedule
                        </Button>
                        <Button
                            type="button"
                            disabled={isWorking || !enabled}
                            onClick={() => ask(setIsConfirming)}
                            data-test="send-broadcast-button"
                        >
                            <Send />
                            Send now
                        </Button>
                    </div>
                </form>

                <BroadcastPreview
                    url={preview.url(broadcast.id)}
                    subject={form.data.subject}
                    body={form.data.body}
                />
            </div>

            <Dialog open={isConfirming} onOpenChange={setIsConfirming}>
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>Send this broadcast now?</DialogTitle>
                    <DialogDescription>
                        {segment
                            ? `It goes to everyone in ${segment.name} who can be emailed: ${segment.emailable} ${segment.emailable === 1 ? 'address' : 'addresses'} at the moment. An email that has gone cannot be taken back.`
                            : 'Pick the segment it goes to first.'}
                    </DialogDescription>
                    {segment && (
                        <DialogBody>
                            <MarketingConsent
                                id="send-consent"
                                checked={hasConsent}
                                onChange={setHasConsent}
                                error={errors.consent}
                            />
                        </DialogBody>
                    )}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setIsConfirming(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            disabled={isWorking || !segment || !hasConsent}
                            onClick={() =>
                                saveThen(() =>
                                    post(send.url(broadcast.id), {
                                        consent: hasConsent,
                                    }),
                                )
                            }
                            data-test="confirm-send-broadcast-button"
                        >
                            <Send />
                            Send now
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={isScheduling} onOpenChange={setIsScheduling}>
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>Schedule this broadcast</DialogTitle>
                    <DialogDescription>
                        It starts going out at this time, to whoever is in its
                        segment then. Until then you can cancel it and change
                        it.
                    </DialogDescription>
                    <form onSubmit={schedule} className="space-y-5">
                        <DialogBody className="space-y-5">
                            <FormField
                                id="broadcast-scheduled_at"
                                label="Send at"
                                error={errors.scheduled_at}
                            >
                                <Input
                                    id="broadcast-scheduled_at"
                                    type="datetime-local"
                                    value={scheduledAt}
                                    onChange={(event) =>
                                        setScheduledAt(event.target.value)
                                    }
                                    required
                                />
                            </FormField>
                            <MarketingConsent
                                id="schedule-consent"
                                checked={hasConsent}
                                onChange={setHasConsent}
                                error={errors.consent}
                            />
                        </DialogBody>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={() => setIsScheduling(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={isWorking || !hasConsent}
                            >
                                <CalendarClock />
                                Schedule
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </>
    );
}
