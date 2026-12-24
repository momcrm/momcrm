import { Link, router } from '@inertiajs/react';
import { ListFilter, RefreshCw, Save } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import SaveSegmentDialog from '@/components/segments/save-segment-dialog';
import type {
    OpenedSegment,
    SegmentFilters,
    SegmentTarget,
} from '@/components/segments/save-segment-dialog';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { index, update } from '@/routes/segments';

/**
 * What a list offers about segments in its Options menu: saving its filters
 * as a new segment, putting them into the segment it was opened from once
 * they differ, and the way to the team's segments. `dialog` goes anywhere
 * on the page; `title` is what the list is called while it shows a segment.
 */
export function useSegmentOptions({
    target,
    filters,
    segment,
}: {
    target: SegmentTarget;
    /** The filters the list has on, as a segment keeps them. */
    filters: SegmentFilters;
    /** The segment the list was opened from. */
    segment: OpenedSegment | null;
}): { items: ReactNode; dialog: ReactNode; title: string | null } {
    const [isSaving, setIsSaving] = useState(false);

    const updateSegment = (opened: OpenedSegment) =>
        router.put(
            update.url(opened.id),
            { filters },
            {
                only: ['segment'],
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    const message = Object.values(errors)[0];

                    if (message) {
                        toast.error(message);
                    }
                },
            },
        );

    return {
        items: (
            <>
                {segment?.changed && (
                    <DropdownMenuItem onSelect={() => updateSegment(segment)}>
                        <RefreshCw />
                        <span className="truncate">Update {segment.name}</span>
                    </DropdownMenuItem>
                )}
                <DropdownMenuItem onSelect={() => setIsSaving(true)}>
                    <Save />
                    Save as segment
                </DropdownMenuItem>
                <DropdownMenuItem asChild>
                    <Link href={index()}>
                        <ListFilter />
                        Segments
                    </Link>
                </DropdownMenuItem>
            </>
        ),
        dialog: (
            <SaveSegmentDialog
                open={isSaving}
                onOpenChange={setIsSaving}
                target={target}
                filters={filters}
            />
        ),
        title: segment
            ? `${segment.name}${segment.changed ? ' (changed)' : ''}`
            : null,
    };
}
