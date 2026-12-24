import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import type { BroadcastSegment } from '@/components/broadcasts/broadcast-editor';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as segmentsIndex } from '@/routes/segments';
import { update } from '@/routes/sequences';

/**
 * A sequence's name, the segment its people come from and where answers
 * to its emails go. The segment is fixed once the sequence has been
 * turned on, as that is where the people going through it came from.
 */
export default function SequenceSettings({
    sequence,
    segments,
    fromAddress,
    segmentError,
}: {
    sequence: {
        id: string;
        name: string;
        reply_to: string | null;
        segment_id: string | null;
        segment_name: string | null;
        started_at: string | null;
    };
    segments: BroadcastSegment[];
    /** The address every marketing email is sent from. */
    fromAddress: string;
    /** What turning the sequence on found wrong with its segment. */
    segmentError?: string;
}) {
    const form = useForm({
        name: sequence.name,
        reply_to: sequence.reply_to ?? '',
        segment_id: sequence.segment_id ?? '',
    });
    const hasStarted = sequence.started_at !== null;
    // What turning it on found wrong stands only until a segment is picked.
    const segmentIssue =
        form.errors.segment_id ??
        (form.data.segment_id === '' ? segmentError : undefined);
    const segment = segments.find((item) => item.id === form.data.segment_id);

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            segment_id: data.segment_id === '' ? null : data.segment_id,
        }));
        form.put(update.url(sequence.id), {
            preserveScroll: true,
            onSuccess: () => form.setDefaults(),
        });
    };

    return (
        <form
            onSubmit={submit}
            className="space-y-4 rounded-lg border bg-card p-4"
        >
            <FormField id="sequence-name" label="Name" error={form.errors.name}>
                <Input
                    id="sequence-name"
                    value={form.data.name}
                    onChange={(event) =>
                        form.setData('name', event.target.value)
                    }
                    maxLength={100}
                    aria-invalid={Boolean(form.errors.name)}
                />
            </FormField>

            <FormField
                id="sequence-segment"
                label="For people in"
                error={segmentIssue}
                hint={
                    hasStarted
                        ? 'Fixed since the sequence was first turned on.'
                        : segment
                          ? `${segment.emailable} ${segment.emailable === 1 ? 'address' : 'addresses'} can be emailed now. They all start when it is turned on, and others as they come into the segment.`
                          : undefined
                }
            >
                {segments.length === 0 && !hasStarted ? (
                    <p className="text-sm text-muted-foreground">
                        You have no segments yet.{' '}
                        <a href={segmentsIndex.url()} className="underline">
                            Save one
                        </a>{' '}
                        from your leads or contacts first.
                    </p>
                ) : (
                    <NativeSelect
                        id="sequence-segment"
                        value={form.data.segment_id}
                        onChange={(event) =>
                            form.setData('segment_id', event.target.value)
                        }
                        disabled={hasStarted}
                        aria-invalid={Boolean(segmentIssue)}
                    >
                        <option value="">
                            {hasStarted
                                ? 'Its segment was deleted'
                                : 'Pick a segment'}
                        </option>
                        {segments.map((item) => (
                            <option key={item.id} value={item.id}>
                                {item.name} ({item.target_label})
                            </option>
                        ))}
                    </NativeSelect>
                )}
            </FormField>

            <FormField
                id="sequence-reply_to"
                label="Replies go to"
                error={form.errors.reply_to}
                hint={`Its emails are sent from ${fromAddress} in your team's name.`}
            >
                <Input
                    id="sequence-reply_to"
                    type="email"
                    value={form.data.reply_to}
                    onChange={(event) =>
                        form.setData('reply_to', event.target.value)
                    }
                    placeholder="you@yourcompany.com"
                    aria-invalid={Boolean(form.errors.reply_to)}
                />
            </FormField>

            <Button
                type="submit"
                variant="outline"
                disabled={form.processing || !form.isDirty}
            >
                Save
            </Button>
        </form>
    );
}
