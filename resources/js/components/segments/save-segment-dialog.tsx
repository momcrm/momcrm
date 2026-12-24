import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import { SubmitButton } from '@/components/submit-button';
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
import StoreSegmentController from '@/actions/App/Segment/Controllers/StoreSegmentController';

/** The lists a segment can be saved from. */
export type SegmentTarget = 'lead' | 'contact';

/**
 * The segment a list was opened from. `changed` says the list's filters are
 * no longer the ones it was saved with.
 */
export type OpenedSegment = { id: string; name: string; changed: boolean };

/** A list's filters as its query string has them. */
export type SegmentFilters = Record<string, string | Record<string, string>>;

/**
 * A list's filters as a segment keeps them: the search and filters the
 * server sent back, without how the list is shown or ordered, and with the
 * custom field filters under the key the query string has them at.
 */
export function segmentFilters(
    filters: Record<string, unknown> & {
        custom_fields: Record<string, string>;
    },
): SegmentFilters {
    const kept: SegmentFilters = {};

    for (const [key, value] of Object.entries(filters)) {
        if (
            typeof value === 'string' &&
            !['view', 'sort', 'direction'].includes(key)
        ) {
            kept[key] = value;
        }
    }

    if (Object.keys(filters.custom_fields).length > 0) {
        kept.cf = filters.custom_fields;
    }

    return kept;
}

/**
 * Names the filters a list has on and saves them as a segment: an audience
 * the team can open again, which always shows whoever matches at the time.
 */
export default function SaveSegmentDialog({
    open,
    onOpenChange,
    target,
    filters,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    target: SegmentTarget;
    filters: SegmentFilters;
}) {
    const [openCount, setOpenCount] = useState(0);
    const what = target === 'lead' ? 'leads' : 'contacts';

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    setOpenCount((count) => count + 1);
                }

                onOpenChange(next);
            }}
        >
            <DialogContent className="sm:max-w-md">
                <DialogTitle>Save as segment</DialogTitle>
                <DialogDescription>
                    {Object.keys(filters).length > 0
                        ? `Keeps the search and filters this list has on. The segment always shows the ${what} that match at the time.`
                        : `This list has no filters on, so the segment will be all your ${what}.`}
                </DialogDescription>
                <Form
                    key={openCount}
                    {...StoreSegmentController.form()}
                    transform={(data) => ({ ...data, target, filters })}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogBody>
                                <FormField
                                    id="segment-name"
                                    label="Name"
                                    error={errors.name ?? errors.filters}
                                >
                                    <Input
                                        id="segment-name"
                                        name="name"
                                        maxLength={100}
                                        placeholder="Newsletter"
                                        autoFocus
                                        required
                                    />
                                </FormField>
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
                                    icon={Save}
                                    processing={processing}
                                    data-test="save-segment-button"
                                >
                                    Save segment
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
